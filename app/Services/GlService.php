<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\PayrollRun;
use App\Models\SchoolAsset;
use App\Models\GlAccount;
use App\Models\GlJournal;
use App\Models\GlJournalLine;
use App\Models\GlPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GlService
{
    private const COUNTER = [
        'fee_payment' => '4000',
        'invoice' => '4010',
        'expense' => '5000',
        'payroll' => '5100',
        'loan_disbursement' => '1200',
        'loan_repayment' => '1200',
        'transfer' => '1999',
        'manual' => '9999',
        'opening' => '3000',
        'asset_purchase' => '1500',
        'asset_disposal' => '6100',
        'other_income' => '4020',
        'admission_payment' => '4030',
        'paye_remittance' => '2100',
        'nssf_remittance' => '2110',
        'psssf_remittance' => '2120',
    ];

    public function assertOpen(int $schoolId, $date): void
    {
        $d = Carbon::parse($date);
        $p = GlPeriod::firstOrCreate(
            ['school_id' => $schoolId, 'year' => $d->year, 'month' => $d->month],
            ['closed_at' => null]
        );
        if ($p->isClosed()) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Period '.$d->format('M Y').' is closed.',
            ]);
        }
    }

    public function close(int $schoolId, int $year, int $month): void
    {
        $p = GlPeriod::firstOrCreate(
            ['school_id' => $schoolId, 'year' => $year, 'month' => $month],
            []
        );
        if ($p->isClosed()) {
            throw ValidationException::withMessages(['period' => 'Already closed.']);
        }
        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $due = $this->pendingDepreciationCount($schoolId, $monthStart);
        if ($due > 0) {
            throw ValidationException::withMessages([
                'period' => 'Post depreciation first ('.$due.' asset(s) still due for '.$monthStart->format('M Y').').',
            ]);
        }
        $p->update(['closed_at' => now(), 'closed_by' => Auth::id()]);
    }

    public function pendingDepreciationCount(int $schoolId, Carbon $month): int
    {
        $n = 0;
        foreach (SchoolAsset::where('school_id', $schoolId)->where('status', 'in_use')->get() as $asset) {
            if ($this->monthlyDepAmount($asset, $month) >= 0.01) {
                $n++;
            }
        }

        return $n;
    }

    public function accrueStatutory(PayrollRun $run, bool $lock = true): void
    {
        if (GlJournal::where('source', 'payroll_statutory')->where('source_id', $run->id)->exists()) {
            return;
        }
        $paye = round((float) $run->paye_amount, 2);
        $nssf = round((float) $run->nssf_amount, 2);
        $psssf = round((float) $run->psssf_amount, 2);
        $total = round($paye + $nssf + $psssf, 2);
        if ($total < 0.01) {
            return;
        }
        $lines = [['5100', $total, 0]];
        if ($paye >= 0.01) {
            $lines[] = ['2100', 0, $paye];
        }
        if ($nssf >= 0.01) {
            $lines[] = ['2110', 0, $nssf];
        }
        if ($psssf >= 0.01) {
            $lines[] = ['2120', 0, $psssf];
        }
        $this->write($run->school_id, $run->processed_at ?? $run->pay_period_end ?? now(), 'Statutory '.$run->pay_period_label, 'payroll_statutory', $run->id, $lines, $lock);
    }

    public function accrueMissingStatutory(int $schoolId): void
    {
        PayrollRun::where('school_id', $schoolId)->whereIn('status', ['processed', 'paid'])->get()
            ->each(fn ($r) => $this->accrueStatutory($r, false));
    }

    public function payable(int $schoolId, string $code): float
    {
        $id = GlAccount::where('code', $code)->value('id');
        if (! $id) {
            return 0;
        }
        $row = GlJournalLine::where('gl_account_id', $id)
            ->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId))
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as t')
            ->first();

        return max(0, round((float) ($row->t ?? 0), 2));
    }

    public function fromBankTxn(BankTransaction $txn, BankAccount $account, bool $lock = true): void
    {
        if (GlJournal::where('source', 'bank_transaction')->where('source_id', $txn->id)->exists()) {
            return;
        }
        $cash = $account->kind === 'cash' ? '1000' : '1010';
        $other = self::COUNTER[$txn->source] ?? '9999';
        $amt = (float) $txn->amount;
        $lines = $txn->type === 'credit'
            ? [[$cash, $amt, 0], [$other, 0, $amt]]
            : [[$other, $amt, 0], [$cash, 0, $amt]];
        $this->write($txn->school_id, $txn->occurred_at, $txn->description, 'bank_transaction', $txn->id, $lines, $lock);
    }

    public function capitalizeOwned(\App\Models\SchoolAsset $asset): void
    {
        $amt = (float) $asset->cost;
        if ($amt < 0.01) {
            return;
        }
        if (GlJournal::where('source', 'asset_opening')->where('source_id', $asset->id)->exists()) {
            return;
        }
        $this->write($asset->school_id, $asset->acquired_at, 'Opening asset '.$asset->name, 'asset_opening', $asset->id, [
            ['1500', $amt, 0],
            ['3000', 0, $amt],
        ], true);
    }

    public function postMonthlyDepreciation(int $schoolId, ?Carbon $month = null): int
    {
        $month = ($month ?? now())->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $this->assertOpen($schoolId, $end);
        $n = 0;
        foreach (SchoolAsset::where('school_id', $schoolId)->where('status', 'in_use')->get() as $asset) {
            $amt = $this->monthlyDepAmount($asset, $month);
            if ($amt < 0.01) {
                continue;
            }
            $this->write($schoolId, $end, 'Depreciation '.$month->format('M Y').' '.$asset->name, 'depreciation', $asset->id, [
                ['5200', $amt, 0],
                ['1510', 0, $amt],
            ], true);
            $n++;
        }

        return $n;
    }

    private function monthlyDepAmount(SchoolAsset $asset, Carbon $month): float
    {
        $end = $month->copy()->endOfMonth();
        if (! $asset->isCapitalized()) {
            return 0;
        }
        if ($asset->acquired_at && $asset->acquired_at->gt($end)) {
            return 0;
        }
        if (GlJournal::where('school_id', $asset->school_id)->where('source', 'depreciation')->where('source_id', $asset->id)
            ->whereYear('posted_on', $month->year)->whereMonth('posted_on', $month->month)->exists()) {
            return 0;
        }
        $cost = (float) $asset->cost;
        $salvage = min($cost, max(0, (float) $asset->salvage));
        $life = max(1, (int) $asset->useful_life_years);
        $slice = round(($cost - $salvage) / $life / 12, 2);
        $left = round(($cost - $salvage) - $asset->accumDep(), 2);

        return min($slice, max(0, $left));
    }

    public function disposeAsset(SchoolAsset $asset, $date): void
    {
        if ($asset->status === 'disposed' || GlJournal::where('source', 'asset_disposal')->where('source_id', $asset->id)->exists()) {
            throw ValidationException::withMessages(['asset' => 'Already disposed.']);
        }
        if (! $asset->isCapitalized()) {
            throw ValidationException::withMessages(['asset' => 'Capitalize this asset before disposing.']);
        }
        $cost = round((float) $asset->cost, 2);
        $accum = round(min($cost, max(0, $asset->accumDep())), 2);
        $nbv = round($cost - $accum, 2);
        $lines = [];
        if ($accum >= 0.01) {
            $lines[] = ['1510', $accum, 0];
        }
        if ($nbv >= 0.01) {
            $lines[] = ['6100', $nbv, 0];
        }
        $lines[] = ['1500', 0, $cost];
        $this->write($asset->school_id, $date, 'Dispose '.$asset->name, 'asset_disposal', $asset->id, $lines, true);
    }

    public function opening(BankAccount $account, bool $lock = true): void
    {
        $amt = (float) $account->opening_balance;
        if ($amt < 0.01) {
            return;
        }
        if (GlJournal::where('school_id', $account->school_id)->where('source', 'opening')->where('source_id', $account->id)->exists()) {
            return;
        }
        $cash = $account->kind === 'cash' ? '1000' : '1010';
        $this->write($account->school_id, $account->created_at ?? now(), 'Opening '.$account->name, 'opening', $account->id, [
            [$cash, $amt, 0],
            ['3000', 0, $amt],
        ], $lock);
    }

    public function backfill(int $schoolId): void
    {
        BankAccount::where('school_id', $schoolId)->get()->each(fn ($a) => $this->opening($a, false));
        BankTransaction::with('account')->where('school_id', $schoolId)->orderBy('id')->get()
            ->each(function ($t) {
                if ($t->account) {
                    $this->fromBankTxn($t, $t->account, false);
                }
            });
    }

    public function snapshot(int $schoolId, Carbon $from, Carbon $to): array
    {
        $this->backfill($schoolId);
        $ids = GlAccount::pluck('id', 'code');
        $period = fn ($q) => $q->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId)->whereBetween('posted_on', [$from->toDateString(), $to->toDateString()]));
        $asOf = fn ($q) => $q->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId)->whereDate('posted_on', '<=', $to->toDateString()));

        $net = function ($code, $inPeriod) use ($ids, $period, $asOf) {
            $id = $ids[$code] ?? 0;
            $q = GlJournalLine::query()->where('gl_account_id', $id);
            $inPeriod ? $period($q) : $asOf($q);
            $row = $q->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();

            return [(float) $row->d, (float) $row->c];
        };

        $fees = $net('4000', true)[1] - $net('4000', true)[0];
        $invoiceOther = $net('4010', true)[1] - $net('4010', true)[0];
        $otherIncome = $net('4020', true)[1] - $net('4020', true)[0];
        $admissionIncome = $net('4030', true)[1] - $net('4030', true)[0];
        $disposalGain = $net('6100', true)[1] - $net('6100', true)[0];
        $payroll = $net('5100', true)[0] - $net('5100', true)[1];
        $expensesPaid = $net('5000', true)[0] - $net('5000', true)[1];
        $depreciation = $net('5200', true)[0] - $net('5200', true)[1];
        $loansOut = $net('1200', true)[0];
        $income = $fees + $invoiceOther + $otherIncome + $admissionIncome + $disposalGain;
        $expensesAll = $expensesPaid + $depreciation;
        $out = $expensesPaid + $payroll;
        $surplus = $income - $expensesAll - $payroll;
        $cashDr = $net('1000', true)[0] + $net('1010', true)[0];
        $cashCr = $net('1000', true)[1] + $net('1010', true)[1];
        $cash = $cashDr - $cashCr;
        $cashOnHand = ($net('1000', false)[0] - $net('1000', false)[1]) + ($net('1010', false)[0] - $net('1010', false)[1]);

        $tbRows = [];
        $debitTotal = 0;
        $creditTotal = 0;
        foreach (GlAccount::orderBy('code')->get() as $a) {
            [$d, $c] = $net($a->code, false);
            $bal = $d - $c;
            if (abs($bal) < 0.009) {
                continue;
            }
            $dr = $bal > 0 ? $bal : 0;
            $cr = $bal < 0 ? abs($bal) : 0;
            $tbRows[] = ['code' => $a->code, 'name' => $a->name, 'type' => $a->type, 'debit' => $dr, 'credit' => $cr, 'balance' => $bal];
            $debitTotal += $dr;
            $creditTotal += $cr;
        }

        $assets = 0;
        $liabilities = 0;
        $equity = 0;
        $accounts = [];
        foreach ($tbRows as $r) {
            if ($r['type'] === 'asset') {
                $assets += $r['balance'];
                $accounts[] = ['name' => $r['code'].' '.$r['name'], 'kind' => 'gl', 'balance' => $r['balance']];
            } elseif ($r['type'] === 'liability') {
                $liabilities += -$r['balance'];
            } elseif ($r['type'] === 'equity') {
                $equity += -$r['balance'];
            } elseif ($r['type'] === 'income') {
                $equity += -$r['balance'];
            } else {
                $equity -= $r['balance'];
            }
        }

        [$cashIn, $cashOut, $cashNet] = $this->cashMoves($schoolId, $ids, $from, $to);
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $s = $this->cashMoves($schoolId, $ids, $start, $end);
            $trend[] = ['label' => $start->format('M Y'), 'in' => $s[0], 'out' => $s[1]];
        }

        $period = GlPeriod::firstOrCreate(
            ['school_id' => $schoolId, 'year' => now()->year, 'month' => now()->month],
            []
        );

        return [
            'fees' => $fees,
            'invoiceOther' => $invoiceOther,
            'otherIncome' => $otherIncome,
            'admissionIncome' => $admissionIncome,
            'disposalGain' => $disposalGain,
            'income' => $income,
            'payroll' => $payroll,
            'expensesPaid' => $expensesPaid,
            'expensesAll' => $expensesAll,
            'out' => $out,
            'surplus' => $surplus,
            'cash' => $cash,
            'cashOnHand' => $cashOnHand,
            'cashIn' => $cashIn,
            'cashOut' => $cashOut,
            'cashNet' => $cashNet,
            'loansOut' => $loansOut,
            'byCategory' => collect(['Operating expenses' => $expensesPaid, 'Depreciation' => $depreciation]),
            'trend' => $trend,
            'tbRows' => $tbRows,
            'debitTotal' => $debitTotal,
            'creditTotal' => $creditTotal,
            'accounts' => collect($accounts),
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'invoicesOpen' => 0,
            'fixedAssets' => 0,
            'expensesUnpaid' => 0,
            'loansOutstanding' => max(0, $net('1200', false)[0] - $net('1200', false)[1]),
            'receivables' => 0,
            'tbEquityDr' => 0,
            'tbEquityCr' => 0,
            'glPeriod' => $period,
        ];
    }

    private function cashMoves(int $schoolId, $ids, Carbon $start, Carbon $end): array
    {
        $cashIds = array_values(array_filter([$ids['1000'] ?? null, $ids['1010'] ?? null]));
        if ($cashIds === []) {
            return [0.0, 0.0, 0.0];
        }
        $inPeriod = fn ($q) => $q->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId)->whereBetween('posted_on', [$start->toDateString(), $end->toDateString()]));
        $xferId = $ids['1999'] ?? 0;
        $xferJournals = $xferId
            ? $inPeriod(GlJournalLine::query()->where('gl_account_id', $xferId))->pluck('journal_id')
            : collect();
        $q = $inPeriod(GlJournalLine::query()->whereIn('gl_account_id', $cashIds));
        if ($xferJournals->isNotEmpty()) {
            $q->whereNotIn('journal_id', $xferJournals);
        }
        $row = $q->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
        $in = (float) ($row->d ?? 0);
        $out = (float) ($row->c ?? 0);

        return [$in, $out, round($in - $out, 2)];
    }

    private function write(int $schoolId, $date, ?string $desc, string $source, ?int $sourceId, array $lines, bool $lock): void
    {
        if ($lock) {
            $this->assertOpen($schoolId, $date);
        }
        $codes = GlAccount::pluck('id', 'code');
        $j = GlJournal::create([
            'school_id' => $schoolId,
            'posted_on' => Carbon::parse($date)->toDateString(),
            'description' => $desc,
            'source' => $source,
            'source_id' => $sourceId,
            'created_by' => Auth::id(),
        ]);
        foreach ($lines as [$code, $dr, $cr]) {
            GlJournalLine::create([
                'journal_id' => $j->id,
                'gl_account_id' => $codes[$code],
                'debit' => $dr,
                'credit' => $cr,
            ]);
        }
    }
}
