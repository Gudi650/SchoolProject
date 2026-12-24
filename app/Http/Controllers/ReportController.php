<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Invoice;
use App\Services\AccountantContextService;
use App\Services\GlService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private GlService $gl,
    ) {
    }

    public function index(Request $request)
    {
        $data = $this->pack($request);
        $data['overdue'] = $this->overdue($data['schoolId']);

        return view('AccountantPanel.reports.hub', $data);
    }

    public function profitLoss(Request $request)
    {
        return view('AccountantPanel.reports.profitLoss', $this->pack($request));
    }

    public function cashFlow(Request $request)
    {
        return view('AccountantPanel.reports.cashFlow', $this->pack($request));
    }

    public function trialBalance(Request $request)
    {
        return view('AccountantPanel.reports.trialBalance', $this->pack($request));
    }

    public function balanceSheet(Request $request)
    {
        return view('AccountantPanel.reports.balanceSheet', $this->pack($request));
    }

    public function pdf(Request $request)
    {
        $type = $request->query('type', 'hub');
        abort_unless(in_array($type, ['hub', 'pl', 'cash', 'trial', 'balance'], true), 404);
        $data = $this->pack($request);
        $data['type'] = $type;
        $data['overdue'] = $this->overdue($data['schoolId']);
        $names = ['hub' => 'reports', 'pl' => 'profit-loss', 'cash' => 'cash-flow', 'trial' => 'trial-balance', 'balance' => 'position'];

        return Pdf::loadView('AccountantPanel.reports.pdf', $data)
            ->download($names[$type].'-'.$data['from']->format('Y-m-d').'-'.$data['to']->format('Y-m-d').'.pdf');
    }

    public function closePeriod(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);
        $this->gl->close($schoolId, (int) $data['year'], (int) $data['month']);

        return back()->with('success', 'Period closed. No further posts in that month.');
    }

    private function pack(Request $request): array
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $data = $this->gl->snapshot($schoolId, $from, $to);
        $data['schoolId'] = $schoolId;
        $data['from'] = $from;
        $data['to'] = $to;
        $data['expensesUnpaid'] = (float) Expense::where('school_id', $schoolId)
            ->where('status', 'pending')
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        return $data;
    }

    private function overdue(int $schoolId): float
    {
        return (float) Invoice::where('school_id', $schoolId)
            ->whereIn('status', ['sent', 'partial'])
            ->whereDate('due_date', '<', today())
            ->sum(DB::raw('total - paid_amount'));
    }
}
