<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\SchoolAsset;
use App\Services\AccountantContextService;
use App\Services\BankingLedgerService;
use App\Services\GlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolAssetController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private BankingLedgerService $ledger,
        private GlService $gl,
    ) {
    }

    public function index()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $assets = SchoolAsset::where('school_id', $schoolId)->latest('acquired_at')->limit(100)->get();
        $inUse = $assets->where('status', 'in_use');
        $stats = [
            'count' => $assets->count(),
            'inUse' => $inUse->count(),
            'value' => SchoolAsset::inUseNet($schoolId),
        ];

        $accounts = BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get();

        return view('AccountantPanel.assets.index', compact('assets', 'stats', 'accounts'));
    }

    public function depreciate()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $n = $this->gl->postMonthlyDepreciation($schoolId);

        return back()->with('success', $n ? "Depreciation posted for {$n} asset(s) this month." : 'Nothing to post (already done, fully depreciated, or not capitalized).');
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $fund = $request->validate([
            'fund' => 'required|in:paid,owned',
            'bank_account_id' => 'required_if:fund,paid|nullable|exists:bank_accounts,id',
        ]);
        $row = null;
        DB::transaction(function () use ($request, $schoolId, $fund, &$row) {
            $row = SchoolAsset::create([...$this->validated($request), 'school_id' => $schoolId, 'status' => 'in_use', 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
            $amt = (float) $row->cost;
            if ($amt < 0.01) {
                return;
            }
            if ($fund['fund'] === 'owned') {
                $this->gl->capitalizeOwned($row);
                return;
            }
            $account = BankAccount::where('school_id', $schoolId)->findOrFail($fund['bank_account_id']);
            if ($account->balance() + 0.009 < $amt) {
                throw ValidationException::withMessages(['bank_account_id' => 'Insufficient balance on '.$account->name.'.']);
            }
            $this->ledger->post($schoolId, $account, 'debit', $amt, [
                'description' => 'Asset '.$row->name,
                'source' => 'asset_purchase',
                'source_id' => $row->id,
                'occurred_at' => $row->acquired_at,
            ]);
        });

        return back()->with('success', 'Asset saved and posted to the ledger.');
    }

    public function update(Request $request, int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $row = SchoolAsset::where('school_id', $schoolId)->findOrFail($id);
        abort_if($row->status === 'disposed', 403, 'Disposed assets are locked.');
        $row->update([...$this->validated($request), 'updated_by' => Auth::id(), 'status' => 'in_use']);

        return back()->with('success', 'Asset updated.');
    }

    public function dispose(Request $request, int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $row = SchoolAsset::where('school_id', $schoolId)->findOrFail($id);
        $data = $request->validate([
            'proceeds' => 'required|numeric|min:0',
            'disposed_at' => 'required|date',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
        ]);
        $proceeds = (float) $data['proceeds'];
        if ($proceeds >= 0.01 && empty($data['bank_account_id'])) {
            throw ValidationException::withMessages(['bank_account_id' => 'Select the account for sale proceeds.']);
        }
        DB::transaction(function () use ($row, $schoolId, $data, $proceeds) {
            if ($proceeds >= 0.01) {
                $account = BankAccount::where('school_id', $schoolId)->findOrFail($data['bank_account_id']);
                $this->ledger->post($schoolId, $account, 'credit', $proceeds, [
                    'description' => 'Sale of asset '.$row->name,
                    'source' => 'asset_disposal',
                    'source_id' => $row->id,
                    'occurred_at' => $data['disposed_at'],
                ]);
            }
            $this->gl->disposeAsset($row, $data['disposed_at']);
            $row->update(['status' => 'disposed', 'updated_by' => Auth::id()]);
        });

        return back()->with('success', 'Asset disposed and posted to the ledger.');
    }

    public function destroy(int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $row = SchoolAsset::where('school_id', $schoolId)->findOrFail($id);
        abort_if($row->isCapitalized() || $row->status === 'disposed', 403, 'Cannot delete a capitalized or disposed asset.');
        $row->delete();

        return back()->with('success', 'Asset deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:'.implode(',', SchoolAsset::CATEGORIES),
            'cost' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:100',
            'salvage' => 'nullable|numeric|min:0',
            'acquired_at' => 'required|date',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'status' => 'nullable|in:in_use',
        ]);
        $data['salvage'] = $data['salvage'] ?? 0;

        return $data;
    }
}
