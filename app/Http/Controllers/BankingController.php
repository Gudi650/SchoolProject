<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankAudit;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\BankTransaction;
use App\Services\AccountantContextService;
use App\Services\BankingLedgerService;
use App\Services\BankStatementReconcileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BankingController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private BankingLedgerService $ledger,
        private BankStatementReconcileService $statements,
        private \App\Services\GlService $gl,
    ) {
    }

    public function index(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $accounts = BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get();
        $accounts->each(fn ($a) => $a->computed_balance = $a->balance());

        $bankBalance = (float) $accounts->where('kind', 'bank')->sum('computed_balance');
        $cashBalance = (float) $accounts->where('kind', 'cash')->sum('computed_balance');
        $pendingRecon = BankStatementLine::where('school_id', $schoolId)->whereNull('bank_transaction_id')->count();
        $todayDeposits = (float) BankTransaction::where('school_id', $schoolId)->where('type', 'credit')->whereDate('occurred_at', today())->sum('amount');
        $todayCount = (int) BankTransaction::where('school_id', $schoolId)->where('type', 'credit')->whereDate('occurred_at', today())->count();

        $allTxns = BankTransaction::with('account')->where('school_id', $schoolId)
            ->orderBy('occurred_at')->orderBy('id')->get();
        $runByAccount = $accounts->mapWithKeys(fn ($a) => [$a->id => (float) $a->opening_balance]);
        foreach ($allTxns as $t) {
            $bal = (float) ($runByAccount[$t->bank_account_id] ?? 0);
            $bal += $t->type === 'credit' ? (float) $t->amount : - (float) $t->amount;
            $runByAccount[$t->bank_account_id] = $bal;
            $t->running = $bal;
        }
        $txns = $allTxns->sortByDesc(fn ($t) => [$t->occurred_at?->timestamp ?? 0, $t->id])->take(20)->values();
        $focusTxn = (int) $request->query('txn');
        if ($focusTxn) {
            $hit = $allTxns->firstWhere('id', $focusTxn);
            if ($hit && ! $txns->contains('id', $focusTxn)) {
                $txns = $txns->prepend($hit)->values();
            }
        }

        $cashIds = $accounts->where('kind', 'cash')->pluck('id');
        $cashBookDays = 4;
        $cashBook = [];
        $running = $cashBalance;
        for ($i = 0; $i < $cashBookDays; $i++) {
            $day = now()->subDays($i)->startOfDay();
            $in = $cashIds->isEmpty() ? 0 : (float) BankTransaction::whereIn('bank_account_id', $cashIds)->where('type', 'credit')->whereDate('occurred_at', $day)->sum('amount');
            $out = $cashIds->isEmpty() ? 0 : (float) BankTransaction::whereIn('bank_account_id', $cashIds)->where('type', 'debit')->whereDate('occurred_at', $day)->sum('amount');
            $opening = $running - $in + $out;
            $cashBook[] = [
                'date' => $day->copy(),
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'closing' => $running,
            ];
            $running = $opening;
        }

        $statement = BankStatementImport::with(['account', 'lines'])
            ->where('school_id', $schoolId)
            ->latest('id')
            ->first();
        $unpresentedStatement = collect();
        $unpresentedBooks = collect();
        if ($statement) {
            $unpresentedStatement = $statement->lines->whereNull('bank_transaction_id')->values();
            $from = $statement->lines->min('occurred_on');
            $to = $statement->lines->max('occurred_on');
            if ($from && $to) {
                $unpresentedBooks = BankTransaction::where('school_id', $schoolId)
                    ->where('bank_account_id', $statement->bank_account_id)
                    ->whereDate('occurred_at', '>=', $from)
                    ->whereDate('occurred_at', '<=', $to)
                    ->whereDoesntHave('statementLine')
                    ->orderBy('occurred_at')
                    ->get();
            }
        }

        return view('AccountantPanel.bankingCash', [
            'accounts' => $accounts,
            'txns' => $txns,
            'cashBook' => $cashBook,
            'cashBookDays' => $cashBookDays,
            'bankBalance' => $bankBalance,
            'cashBalance' => $cashBalance,
            'todayDeposits' => $todayDeposits,
            'todayCount' => $todayCount,
            'pendingRecon' => $pendingRecon,
            'focusTxn' => $focusTxn ?? 0,
            'statement' => $statement,
            'unpresentedStatement' => $unpresentedStatement,
            'unpresentedBooks' => $unpresentedBooks,
        ]);
    }

    public function storeAccount(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'kind' => 'required|in:bank,cash',
            'account_type' => 'nullable|string|max:32',
            'account_number' => 'nullable|string|max:64',
            'opening_balance' => 'nullable|numeric|min:0|max:999999999999999.99',
        ]);

        $account = BankAccount::create([
            ...$data,
            'school_id' => $schoolId,
            'opening_balance' => $data['opening_balance'] ?? 0,
            'created_by' => Auth::id(),
        ]);

        BankAudit::create([
            'school_id' => $schoolId,
            'subject' => 'account',
            'subject_id' => $account->id,
            'user_id' => Auth::id(),
            'action' => 'created',
            'changes' => ['after' => $data],
        ]);
        $this->gl->opening($account);

        return redirect()->route('accounting.bankingCashManagement')->with('success', 'Account added.');
    }

    public function storeTransaction(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'type' => 'required|in:credit,debit',
            'purpose' => 'required|in:other_income,expense,manual',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:100',
            'occurred_at' => 'required|date',
        ]);
        if ($data['type'] === 'credit' && $data['purpose'] === 'expense') {
            return back()->withErrors(['purpose' => 'A deposit cannot be an expense. Use other income or unclassified.'])->withInput();
        }
        if ($data['type'] === 'debit' && $data['purpose'] === 'other_income') {
            return back()->withErrors(['purpose' => 'A withdrawal cannot be other income. Use expense or unclassified.'])->withInput();
        }

        $account = BankAccount::where('school_id', $schoolId)->findOrFail($data['bank_account_id']);
        $this->ledger->post($schoolId, $account, $data['type'], (float) $data['amount'], [
            'description' => $data['description'] ?? 'Manual',
            'reference' => $data['reference'] ?? null,
            'occurred_at' => $data['occurred_at'],
            'source' => $data['purpose'],
        ]);

        return redirect()->route('accounting.bankingCashManagement')->with('success', 'Transaction added.');
    }

    public function transfer(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'from_account_id' => 'required|exists:bank_accounts,id|different:to_account_id',
            'to_account_id' => 'required|exists:bank_accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'occurred_at' => 'required|date',
            'description' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:100',
        ]);

        $from = BankAccount::where('school_id', $schoolId)->findOrFail($data['from_account_id']);
        $to = BankAccount::where('school_id', $schoolId)->findOrFail($data['to_account_id']);
        $this->ledger->transfer($schoolId, $from, $to, (float) $data['amount'], [
            'occurred_at' => $data['occurred_at'],
            'description' => $data['description'] ?: null,
            'reference' => $data['reference'] ?: null,
        ]);

        return redirect()->route('accounting.bankingCashManagement')->with('success', 'Transfer posted.');
    }

    public function importStatement(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);
        $account = BankAccount::where('school_id', $schoolId)->findOrFail($data['bank_account_id']);
        $import = $this->statements->import($schoolId, $account, $request->file('file'));
        $left = $import->line_count - $import->matched_count;

        return redirect()->route('accounting.bankingCashManagement')
            ->with('success', "Statement imported: {$import->matched_count} matched, {$left} unpresented on statement.");
    }
}
