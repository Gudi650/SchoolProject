<?php

namespace App\Http\Controllers;

use App\Models\AdmissionPayment;
use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\LoanApplication;
use App\Models\PayrollConfigurations;
use App\Models\PayrollRun;
use App\Models\School;
use App\Models\SchoolAdmissionFee;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\BankTransaction;
use App\Models\budget;
use App\Models\Invoice;
use App\Models\BudgetAudit;
use App\Models\studentEnrollDetails;
use App\Services\AccountantContextService;
use App\Services\BankingLedgerService;
use App\Services\GlService;
use App\Services\StudentFeeService;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AccountantController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private BankingLedgerService $ledger,
        private GlService $gl,
        private StudentFeeService $fees,
    ) {
    }

    public function dashboard()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();

        if (!$schoolId) {
            return view('AccountantPanel.dashboard', ['schoolId' => null, 'stats' => [], 'recentActivity' => collect(), 'payrollTrend' => []]);
        }

        $monthStart = now()->startOfMonth();

        $payrollThisMonth = PayrollRun::where('school_id', $schoolId)
            ->where('status', 'processed')
            ->where(function ($q) use ($monthStart) {
                $q->where('paid_at', '>=', $monthStart)
                    ->orWhere(fn ($q2) => $q2->whereNull('paid_at')->where('created_at', '>=', $monthStart));
            })
            ->get();

        $latestBudget = budget::where('school_id', $schoolId)->latest()->first();
        $budgetTotal = (float) ($latestBudget?->total_amount ?? 0);
        $budgetAllocated = $latestBudget
            ? (float) $latestBudget->categories()->sum('amount')
            : 0;

        $stats = [
            'students' => Student::where('school_id', $schoolId)->count(),
            'teachers' => Teacher::where('school_id', $schoolId)->count(),
            'feeStructures' => FeeStructure::where('school_id', $schoolId)->count(),
            'pendingLoans' => LoanApplication::where('school_id', $schoolId)->whereIn('status', ['pending', 'under_review'])->count(),
            'approvedLoans' => LoanApplication::where('school_id', $schoolId)->where('status', 'approved')->count(),
            'payrollRunsMonth' => $payrollThisMonth->count(),
            'payrollNetMonth' => (float) $payrollThisMonth->sum('net_salary'),
            'pendingEnrollments' => studentEnrollDetails::where('status', 'pending')
                ->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))
                ->count(),
            'budgetTotal' => $budgetTotal,
            'budgetAllocated' => $budgetAllocated,
            'payrollEmployees' => PayrollConfigurations::where('school_id', $schoolId)->count(),
            'loansDisbursedMonth' => LoanApplication::where('school_id', $schoolId)->where('status', 'disbursed')->where('disbursed_at', '>=', $monthStart)->count(),
            'rejectedLoans' => LoanApplication::where('school_id', $schoolId)->where('status', 'rejected')->count(),
            'feeConfiguredTotal' => (float) FeeStructure::where('school_id', $schoolId)->get()->sum(fn ($f) => (float) $f->tuition_fee + (float) $f->transport_fee + (float) $f->hostel_fee + (float) $f->library_fee + (float) $f->exam_fee),
            'collectedMonth' => (float) FeePayment::where('school_id', $schoolId)->where('paid_at', '>=', $monthStart)->sum('amount'),
            'collectedToday' => (float) FeePayment::where('school_id', $schoolId)->whereDate('paid_at', today())->sum('amount'),
            'admissionMonth' => (float) $this->liveAdmissionPay($schoolId)->where('paid_at', '>=', $monthStart)->sum('amount'),
        ];

        $payrollTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $payrollTrend[] = [
                'label' => $start->format('M Y'),
                'total' => (float) PayrollRun::where('school_id', $schoolId)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('net_salary'),
            ];
        }

        $recentPayrolls = PayrollRun::where('school_id', $schoolId)->latest()->limit(5)->get();
        $recentLoans = LoanApplication::where('school_id', $schoolId)->latest()->limit(5)->get();

        $recentActivity = collect()
            ->merge($recentPayrolls->map(fn ($r) => [
                'type' => 'payroll',
                'title' => 'Payroll — ' . ($r->pay_period_label ?? 'Run'),
                'meta' => ucfirst($r->status) . ' · ' . $r->created_at->diffForHumans(),
                'amount' => (float) $r->net_salary,
                'at' => $r->created_at,
            ]))
            ->merge($recentLoans->map(fn ($l) => [
                'type' => 'loan',
                'title' => 'Loan ' . ($l->loan_reference ?? '#' . $l->id),
                'meta' => ucfirst(str_replace('_', ' ', (string) $l->status)) . ' · ' . $l->created_at->diffForHumans(),
                'amount' => (float) $l->amount,
                'at' => $l->created_at,
            ]))
            ->sortByDesc('at')
            ->take(6)
            ->values();

        $school = School::find($schoolId);
        $user = Auth::user();
        $alerts = array_values(array_filter([
            ($stats['pendingLoans'] ?? 0) > 0 ? ['text' => $stats['pendingLoans'] . ' loan(s) need review', 'url' => route('accounting.proposalManagement')] : null,
            ($stats['approvedLoans'] ?? 0) > 0 ? ['text' => $stats['approvedLoans'] . ' loan(s) ready to disburse', 'url' => route('accounting.loanDisbursements')] : null,
            ($stats['pendingEnrollments'] ?? 0) > 0 ? ['text' => $stats['pendingEnrollments'] . ' enrollment pending', 'url' => route('accounting.enrollmentIncome')] : null,
            $budgetTotal <= 0 ? ['text' => 'No budget set', 'url' => route('accounting.createBudget')] : null,
            ($overdueInv = Invoice::where('school_id', $schoolId)->whereIn('status', ['sent', 'partial'])->whereDate('due_date', '<', today())->count()) > 0
                ? ['text' => $overdueInv.' invoice(s) overdue', 'url' => route('accounting.invoiceManagement')] : null,
        ]));

        return view('AccountantPanel.dashboard', compact('schoolId', 'stats', 'payrollTrend', 'recentActivity', 'school', 'user', 'alerts', 'latestBudget'));
    }

    public function feeManagement()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $structures = $schoolId
            ? FeeStructure::with('classes')->where('school_id', $schoolId)->latest()->get()
            : collect();

        $rows = $structures->map(function (FeeStructure $structure) {
            $standard = (float) $structure->tuition_fee
                + (float) $structure->transport_fee
                + (float) $structure->hostel_fee
                + (float) $structure->library_fee
                + (float) $structure->exam_fee;
            $custom = collect($structure->dynamic_attributes['all_components'] ?? [])
                ->sum(fn ($component) => (float) ($component['amount'] ?? 0));

            return [
                'scope' => $structure->for === 'specific' ? 'Specific classes' : 'General',
                'classes' => $structure->classes->pluck('name')->filter()->implode(', ') ?: '—',
                'tuition' => (float) $structure->tuition_fee,
                'other' => (float) $structure->transport_fee + (float) $structure->hostel_fee + (float) $structure->library_fee + (float) $structure->exam_fee + $custom,
                'total' => $standard + $custom,
                'currency' => $structure->currency,
            ];
        });

        $stats = [
            'count' => $rows->count(),
            'general' => $rows->where('scope', 'General')->count(),
            'specific' => $rows->where('scope', 'Specific classes')->count(),
            'configuredTotal' => (float) $rows->sum('total'),
        ];

        return view('AccountantPanel.feeManagement', compact('schoolId', 'rows', 'stats'));
    }

    public function feeAnalytics()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $monthStart = now()->startOfMonth();
        $yearStart = now()->startOfYear();
        $pay = fn () => FeePayment::where('school_id', $schoolId);

        $collectedMonth = $schoolId ? (float) $pay()->where('paid_at', '>=', $monthStart)->sum('amount') : 0;
        $collectedToday = $schoolId ? (float) $pay()->whereDate('paid_at', today())->sum('amount') : 0;
        $collectedYtd = $schoolId ? (float) $pay()->where('paid_at', '>=', $yearStart)->sum('amount') : 0;
        $count = $schoolId ? (int) $pay()->count() : 0;
        $students = $schoolId ? Student::where('school_id', $schoolId)->count() : 0;
        $paidStudents = $schoolId ? (int) $pay()->distinct('student_id')->count('student_id') : 0;

        $byMethod = $schoolId
            ? $pay()->selectRaw('payment_method, COUNT(*) as n, SUM(amount) as total')
                ->groupBy('payment_method')
                ->get()
            : collect();
        $methodMax = max(1, (float) $byMethod->max('total'));

        $trend = [];
        $trendMax = 1;
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $total = $schoolId ? (float) $pay()->whereBetween('paid_at', [$start, $end])->sum('amount') : 0;
            $trend[] = ['label' => $start->format('M'), 'total' => $total];
            $trendMax = max($trendMax, $total);
        }

        $recent = $schoolId
            ? FeePayment::with('student')->where('school_id', $schoolId)->latest('paid_at')->limit(15)->get()
            : collect();

        return view('AccountantPanel.fees.analytics', compact(
            'schoolId', 'collectedMonth', 'collectedToday', 'collectedYtd', 'count',
            'students', 'paidStudents', 'byMethod', 'methodMax', 'trend', 'trendMax', 'recent'
        ));
    }

    public function search(Request $request)
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $q = trim((string) $request->get('q', ''));
        $students = collect();
        $invoices = collect();
        $payments = collect();
        $admissionPayments = collect();
        $transactions = collect();

        if ($schoolId && strlen($q) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $nameMatch = function ($w) use ($like, $q) {
                $w->where('fname', 'like', $like)
                    ->orWhere('lname', 'like', $like)
                    ->orWhere('email', 'like', $like);
                foreach (preg_split('/\s+/', $q) as $part) {
                    if (strlen($part) < 2) {
                        continue;
                    }
                    $p = '%'.$part.'%';
                    $w->orWhere('fname', 'like', $p)->orWhere('lname', 'like', $p);
                }
            };
            $students = Student::where('school_id', $schoolId)
                ->where($nameMatch)
                ->orderBy('fname')
                ->limit(15)
                ->get();
            $invoices = Invoice::with('student')->where('school_id', $schoolId)
                ->where(function ($w) use ($like) {
                    $w->where('invoice_number', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('reference', 'like', $like);
                })
                ->latest()
                ->limit(15)
                ->get();
            $payments = FeePayment::with('student')->where('school_id', $schoolId)
                ->where(function ($w) use ($like, $nameMatch) {
                    $w->where('reference', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('student', $nameMatch);
                })
                ->latest('paid_at')
                ->limit(15)
                ->get();
            $admissionPayments = AdmissionPayment::with(['applicant.studentEnrollment'])->where('school_id', $schoolId)
                ->where(function ($w) use ($like, $q) {
                    $w->where('reference', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('applicant.studentEnrollment', function ($en) use ($like, $q) {
                            $en->where('fname', 'like', $like)->orWhere('lname', 'like', $like);
                            foreach (preg_split('/\s+/', $q) as $part) {
                                if (strlen($part) < 2) {
                                    continue;
                                }
                                $p = '%'.$part.'%';
                                $en->orWhere('fname', 'like', $p)->orWhere('lname', 'like', $p);
                            }
                        });
                })
                ->latest('paid_at')
                ->limit(15)
                ->get();
            $transactions = BankTransaction::with('account')->where('school_id', $schoolId)
                ->where(function ($w) use ($like) {
                    $w->where('description', 'like', $like)
                        ->orWhere('reference', 'like', $like);
                })
                ->latest('occurred_at')
                ->limit(15)
                ->get();
        }

        return view('AccountantPanel.search', compact(
            'schoolId', 'q', 'students', 'invoices', 'payments', 'admissionPayments', 'transactions'
        ));
    }

    public function payrollHub()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $monthStart = now()->startOfMonth();

        $configs = $schoolId
            ? PayrollConfigurations::with(['employee', 'teachers'])->where('school_id', $schoolId)->get()
            : collect();

        $runs = $schoolId
            ? PayrollRun::with(['payrollConfiguration.employee', 'payrollConfiguration.teachers'])
                ->where('school_id', $schoolId)
                ->latest()
                ->limit(25)
                ->get()
            : collect();

        $monthRuns = $schoolId
            ? PayrollRun::where('school_id', $schoolId)
                ->where(function ($q) use ($monthStart) {
                    $q->where('paid_at', '>=', $monthStart)
                        ->orWhere(fn ($q2) => $q2->whereNull('paid_at')->where('created_at', '>=', $monthStart));
                })
                ->get()
            : collect();

        $processed = $monthRuns->whereIn('status', ['processed', 'paid']);

        $stats = [
            'employees' => $configs->count(),
            'configuredNet' => (float) $configs->sum('net_salary'),
            'configuredGross' => (float) $configs->sum('gross_salary'),
            'monthRuns' => $monthRuns->count(),
            'monthNet' => (float) $processed->sum('net_salary'),
            'processedCount' => $processed->count(),
            'draftCount' => $monthRuns->where('status', 'draft')->count(),
            'loanDeductions' => (float) $processed->sum('loan_deductions_total'),
            'paye' => (float) $processed->sum('paye_amount'),
            'nssf' => (float) $processed->sum('nssf_amount'),
            'psssf' => (float) $processed->sum('psssf_amount'),
        ];
        $stats['pension'] = $stats['nssf'] + $stats['psssf'];
        if ($schoolId) {
            $this->gl->accrueMissingStatutory($schoolId);
            $stats['payeDue'] = $this->gl->payable($schoolId, '2100');
            $stats['nssfDue'] = $this->gl->payable($schoolId, '2110');
            $stats['psssfDue'] = $this->gl->payable($schoolId, '2120');
        } else {
            $stats['payeDue'] = $stats['nssfDue'] = $stats['psssfDue'] = 0;
        }
        $stats['statutoryDue'] = $stats['payeDue'] + $stats['nssfDue'] + $stats['psssfDue'];

        $accounts = $schoolId
            ? BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get()
            : collect();
        $needsBank = $configs->contains(fn ($c) => ($c->payment_method ?? 'bank') !== 'cash');
        $needsCash = $configs->contains(fn ($c) => ($c->payment_method ?? '') === 'cash');

        return view('AccountantPanel.payrolls.payroll', compact('schoolId', 'configs', 'runs', 'stats', 'accounts', 'needsBank', 'needsCash'));
    }

    public function payrollPayslip(int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $run = PayrollRun::with(['payrollConfiguration.employee', 'payrollConfiguration.teachers'])
            ->where('school_id', $schoolId)
            ->findOrFail($id);
        abort_unless(in_array($run->status, ['processed', 'paid'], true), 403, 'Process payroll first.');
        $school = School::find($schoolId);
        $cfg = $run->payrollConfiguration;
        $staff = $cfg?->employee?->full_name
            ?? trim(($cfg?->teachers?->fname ?? '').' '.($cfg?->teachers?->lname ?? ''))
            ?: 'Staff';
        $gross = (float) $run->base_salary + (float) $run->total_allowances;
        $file = 'payslip-'.$run->id.'-'.str_replace(' ', '-', strtolower($run->pay_period_label ?: 'period')).'.pdf';

        return Pdf::loadView('AccountantPanel.payrolls.payslip', compact('run', 'school', 'staff', 'gross'))
            ->download($file);
    }

    public function remitStatutory(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $this->gl->accrueMissingStatutory($schoolId);
        $data = $request->validate([
            'kind' => 'required|in:paye,nssf,psssf',
            'amount' => 'required|numeric|min:0.01',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'occurred_at' => 'required|date',
        ]);
        $codes = ['paye' => '2100', 'nssf' => '2110', 'psssf' => '2120'];
        $sources = ['paye' => 'paye_remittance', 'nssf' => 'nssf_remittance', 'psssf' => 'psssf_remittance'];
        $due = $this->gl->payable($schoolId, $codes[$data['kind']]);
        if ((float) $data['amount'] - $due > 0.009) {
            throw ValidationException::withMessages(['amount' => 'Outstanding '.$data['kind'].' is '.$due.'.']);
        }
        $account = BankAccount::where('school_id', $schoolId)->findOrFail($data['bank_account_id']);
        if ($account->balance() + 0.009 < (float) $data['amount']) {
            throw ValidationException::withMessages(['bank_account_id' => 'Insufficient balance.']);
        }
        $this->ledger->post($schoolId, $account, 'debit', (float) $data['amount'], [
            'description' => strtoupper($data['kind']).' remittance',
            'source' => $sources[$data['kind']],
            'occurred_at' => $data['occurred_at'],
        ]);

        return back()->with('success', strtoupper($data['kind']).' remitted.');
    }

    public function loansHub()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();

        $loans = $schoolId
            ? LoanApplication::with(['user', 'loanType'])->where('school_id', $schoolId)->latest()->get()
            : collect();

        $active = $loans->whereIn('status', ['disbursed', 'active']);
        $counts = [
            'total' => $loans->count(),
            'pending' => $loans->where('status', 'pending')->count(),
            'under_review' => $loans->where('status', 'under_review')->count(),
            'approved' => $loans->where('status', 'approved')->count(),
            'rejected' => $loans->where('status', 'rejected')->count(),
            'disbursed' => $loans->whereIn('status', ['disbursed', 'active', 'completed'])->count(),
        ];

        $stats = [
            'portfolio' => (float) $active->sum('amount'),
            'activeCount' => $active->count(),
            'repaid' => (float) $active->sum('total_paid'),
            'outstanding' => (float) $active->sum(fn ($loan) => max(0, (float) $loan->total_repayment - (float) $loan->total_paid)),
            'awaitingAmount' => (float) $loans->whereIn('status', ['pending', 'under_review'])->sum('amount'),
            'approvedAmount' => (float) $loans->where('status', 'approved')->sum('amount'),
        ];

        return view('AccountantPanel.Loans.dashboard', [
            'schoolId' => $schoolId,
            'loans' => $loans->take(20),
            'counts' => $counts,
            'stats' => $stats,
        ]);
    }

    public function budgetHub()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();

        $budgets = $schoolId
            ? budget::with(['categories.department'])->where('school_id', $schoolId)->latest()->get()
            : collect();

        $latest = $budgets->first();
        $allocated = $latest ? (float) $latest->categories->sum('amount') : 0;
        $total = (float) ($latest?->total_amount ?? 0);

        $spentByCategory = collect();
        $payrollSpent = 0.0;
        $orphanBank = 0.0;
        if ($schoolId && $latest?->start_date && $latest?->end_date) {
            $from = $latest->start_date;
            $to = $latest->end_date;
            $spentByCategory = Expense::where('school_id', $schoolId)
                ->where('status', 'paid')
                ->whereBetween('expense_date', [$from, $to])
                ->selectRaw('LOWER(category) as cat, SUM(amount) as total')
                ->groupByRaw('LOWER(category)')
                ->pluck('total', 'cat');
            $payrollSpent = (float) PayrollRun::where('school_id', $schoolId)
                ->whereIn('status', ['processed', 'paid'])
                ->whereDate('pay_period_start', '<=', $to)
                ->whereDate('pay_period_end', '>=', $from)
                ->selectRaw('COALESCE(SUM(base_salary + total_allowances), 0) as gross')
                ->value('gross');
            $orphanBank = (float) BankTransaction::where('school_id', $schoolId)
                ->where('type', 'debit')
                ->where('source', 'expense')
                ->whereNull('source_id')
                ->whereDate('occurred_at', '>=', $from)
                ->whereDate('occurred_at', '<=', $to)
                ->sum('amount');
        }

        $salaryKeys = ['payroll', 'salary', 'salaries', 'wages'];
        $spent = 0.0;
        $categoryVariance = collect();
        $lineKeys = [];
        $hasPayrollLine = false;
        if ($latest) {
            foreach ($latest->categories->groupBy(fn ($l) => strtolower(trim((string) $l->expense_type))) as $key => $lines) {
                $lineKeys[] = $key;
                $isPayroll = in_array($key, $salaryKeys, true);
                $hasPayrollLine = $hasPayrollLine || $isPayroll;
                $raw = $isPayroll ? $payrollSpent : (float) ($spentByCategory[$key] ?? 0);
                $plan = (float) $lines->sum('amount');
                $categoryVariance->push([
                    'name' => $lines->first()->expense_type,
                    'plan' => $plan,
                    'spent' => $raw,
                    'remaining' => $plan - $raw,
                    'payroll' => $isPayroll,
                ]);
                $spent += $raw;
            }
        }
        $unbudgeted = (float) $spentByCategory
            ->reject(fn ($_, $cat) => in_array((string) $cat, $lineKeys, true))
            ->sum();
        if (! $hasPayrollLine) {
            $unbudgeted += $payrollSpent;
        }
        $unbudgeted += $orphanBank;
        if ($unbudgeted > 0.009) {
            $categoryVariance->push([
                'name' => 'Unbudgeted',
                'plan' => 0,
                'spent' => $unbudgeted,
                'remaining' => -$unbudgeted,
                'payroll' => false,
            ]);
            $spent += $unbudgeted;
        }

        $departmentTotals = $latest
            ? $latest->categories
                ->groupBy(fn ($category) => $category->department_id ?: 0)
                ->map(function ($rows) use ($total) {
                    $amount = (float) $rows->sum('amount');

                    return [
                        'name' => $rows->first()->department->department_name ?? 'Unassigned',
                        'allocated' => $amount,
                        'lines' => $rows->count(),
                        'share' => $total > 0 ? min(100, round(($amount / $total) * 100, 1)) : 0,
                    ];
                })
                ->sortByDesc('allocated')
                ->values()
            : collect();

        $stats = [
            'count' => $budgets->count(),
            'total' => $total,
            'allocated' => $allocated,
            'spent' => $spent,
            'remaining' => $allocated - $spent,
            'overspend' => max(0, $spent - $allocated),
            'unallocated' => $total - $allocated,
            'departments' => $departmentTotals->count(),
        ];

        $audits = $schoolId
            ? BudgetAudit::with('user')->where('school_id', $schoolId)->latest('created_at')->limit(20)->get()
            : collect();

        return view('AccountantPanel.budget', compact('schoolId', 'budgets', 'latest', 'departmentTotals', 'categoryVariance', 'stats', 'audits'));
    }

    public function enrollmentIncome()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $expected = $schoolId
            ? (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0)
            : 0;
        $voidedIds = $schoolId ? $this->voidedAdmissionIds($schoolId) : collect();
        $live = $schoolId ? $this->liveAdmissionPay($schoolId) : null;
        $applicantPay = $live ? (clone $live)->whereNotNull('student_enroll_detail_id') : null;
        $payments = $schoolId
            ? AdmissionPayment::with(['applicant.studentEnrollment'])->where('school_id', $schoolId)->latest('paid_at')->limit(50)->get()
            : collect();
        $paidMap = $applicantPay
            ? (clone $applicantPay)->selectRaw('student_enroll_detail_id, SUM(amount) as total')->groupBy('student_enroll_detail_id')->pluck('total', 'student_enroll_detail_id')
            : collect();
        $leftoverStudent = $live
            ? (clone $live)->whereNull('student_enroll_detail_id')->whereNotNull('student_id')->count()
            : 0;
        $applicants = $schoolId ? $this->interviewApplicants($schoolId) : collect();
        $unpaid = $expected > 0
            ? $applicants->filter(fn ($a) => (float) ($paidMap[$a->id] ?? 0) + 0.009 < $expected)->values()
            : collect();
        $accounts = $schoolId
            ? BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get()
            : collect();
        $stats = [
            'expected' => $expected,
            'collected' => $applicantPay ? (float) $applicantPay->sum('amount') : 0,
            'count' => $applicantPay ? $applicantPay->count() : 0,
            'unpaid' => $unpaid->count(),
            'leftoverStudent' => $leftoverStudent,
        ];

        return view('AccountantPanel.income.enrollmentIncome', compact(
            'schoolId', 'expected', 'payments', 'applicants', 'unpaid', 'paidMap', 'accounts', 'stats', 'voidedIds', 'leftoverStudent'
        ));
    }

    public function saveAdmissionFee(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate(['amount' => 'required|numeric|min:0']);
        SchoolAdmissionFee::updateOrCreate(['school_id' => $schoolId], ['amount' => $data['amount']]);

        return back()->with('success', 'Admission amount saved.');
    }

    public function storeAdmissionPayment(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $validated = $request->validate([
            'applicant_id' => 'required|exists:student_enroll_details,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,mobile,bank',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'paid_at' => 'required|date',
        ]);
        $kind = $this->ledger->kindForMethod($validated['payment_method']);
        $account = BankAccount::where('school_id', $schoolId)->where('kind', $kind)->where('id', $validated['bank_account_id'])->first();
        if (! $account) {
            return back()->withErrors(['bank_account_id' => 'Select an account that matches this payment method.'])->withInput();
        }
        $applicant = studentEnrollDetails::where('id', $validated['applicant_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))
            ->first();
        if (! $applicant) {
            return back()->withErrors(['applicant_id' => 'Not a pending or approved interview applicant.'])->withInput();
        }
        $expected = (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0);
        $already = (float) $this->liveAdmissionPay($schoolId)->where('student_enroll_detail_id', $applicant->id)->sum('amount');
        if ($expected > 0 && $already + 0.009 >= $expected) {
            return back()->withErrors(['applicant_id' => 'Already paid.'])->withInput();
        }
        $payment = AdmissionPayment::create([
            'school_id' => $schoolId,
            'student_id' => null,
            'student_enroll_detail_id' => $applicant->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'paid_at' => $validated['paid_at'],
            'recorded_by' => Auth::id(),
        ]);
        $this->ledger->postFromAdmission($schoolId, $payment, $account);

        return back()->with('success', 'Admission payment recorded.');
    }

    public function voidAdmissionPayment(Request $request, AdmissionPayment $payment)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        abort_unless((int) $payment->school_id === (int) $schoolId, 404);
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $credit = BankTransaction::where('source', 'admission_payment')->where('source_id', $payment->id)->where('type', 'credit')->first();
        abort_unless($credit, 404);
        if (BankTransaction::where('source', 'admission_payment')->where('type', 'debit')->where('source_id', $payment->id)->exists()) {
            return back()->with('error', 'Already voided.');
        }
        $account = BankAccount::where('school_id', $schoolId)->findOrFail($credit->bank_account_id);
        $amt = (float) $payment->amount;
        if ($account->balance() + 0.009 < $amt) {
            throw ValidationException::withMessages(['reason' => 'Insufficient balance on '.$account->name.'.']);
        }
        $this->ledger->post($schoolId, $account, 'debit', $amt, [
            'description' => 'Void: '.$data['reason'],
            'source' => 'admission_payment',
            'source_id' => $payment->id,
            'occurred_at' => $credit->occurred_at,
            'reference' => 'VOID-'.$payment->id,
        ]);

        return back()->with('success', 'Admission payment voided.');
    }

    public function admissionCsvTemplate()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $expected = (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0);
        $date = now()->toDateString();
        $applicants = $this->interviewApplicants($schoolId);
        $paidMap = $this->liveAdmissionPay($schoolId)->whereNotNull('student_enroll_detail_id')->selectRaw('student_enroll_detail_id, SUM(amount) as total')->groupBy('student_enroll_detail_id')->pluck('total', 'student_enroll_detail_id');
        $needAmount = $expected <= 0;
        $rows = $needAmount
            ? $applicants
            : $applicants->filter(fn ($a) => (float) ($paidMap[$a->id] ?? 0) + 0.009 < $expected);

        return response()->streamDownload(function () use ($rows, $expected, $date, $needAmount) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_fname', 'student_mname', 'student_lname', 'parent_fname', 'parent_mname', 'parent_lname', 'email', 'phone', 'amount', 'method', 'paid_at', 'reference', 'notes']);
            $first = true;
            foreach ($rows as $a) {
                $en = $a->studentEnrollment;
                $p = $en?->parentEnrollment;
                fputcsv($out, [
                    $en->fname ?? '',
                    $en->mname ?? '',
                    $en->lname ?? '',
                    $p->fname ?? '',
                    $p->mname ?? '',
                    $p->lname ?? '',
                    $p->email ?? '',
                    $p->phone ?? '',
                    $needAmount ? '' : $expected,
                    'cash',
                    $date,
                    '',
                    $needAmount && $first ? 'Set amount first' : '',
                ]);
                $first = false;
            }
            fclose($out);
        }, 'interviewee-payments.csv', ['Content-Type' => 'text/csv']);
    }

    public function importAdmissionPayments(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
            $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($handle) ?: []);
        $ok = 0;
        $skip = 0;
        $expected = (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0);
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }
            $d = [];
            foreach ($header as $i => $h) {
                $d[$h] = trim((string) ($row[$i] ?? ''));
            }
            $amount = (float) str_replace(',', '', $d['amount'] ?? '0');
            $method = strtolower($d['method'] ?? 'cash');
            if ($amount < 0.01 || ! in_array($method, ['cash', 'mobile', 'bank'], true)) {
                $skip++;
                continue;
            }
            $applicant = $this->findInterviewApplicant($schoolId, $d);
            $account = $this->ledger->accountForMethod($schoolId, $method);
            $already = $applicant
                ? (float) $this->liveAdmissionPay($schoolId)->where('student_enroll_detail_id', $applicant->id)->sum('amount')
                : 0;
            if (! $applicant || ! $account || ($expected > 0 && $already + 0.009 >= $expected)) {
                $skip++;
                continue;
            }
            try {
                $payment = AdmissionPayment::create([
                    'school_id' => $schoolId,
                    'student_id' => null,
                    'student_enroll_detail_id' => $applicant->id,
                    'amount' => $amount,
                    'payment_method' => $method,
                    'reference' => $d['reference'] ?? null,
                    'notes' => $d['notes'] ?? null,
                    'paid_at' => ! empty($d['paid_at']) ? $d['paid_at'] : now(),
                    'recorded_by' => Auth::id(),
                ]);
                $this->ledger->postFromAdmission($schoolId, $payment, $account);
                $ok++;
            } catch (\Throwable $e) {
                $skip++;
            }
        }
        fclose($handle);

        return back()->with('success', "Imported {$ok} payment(s). Skipped {$skip}.");
    }

    public function incomeHub()
    {
        $schoolId = $this->accountantContext->resolveSchoolId();
        $yearStart = now()->startOfYear();
        $monthStart = now()->startOfMonth();
        $pay = fn () => FeePayment::where('school_id', $schoolId);

        $feesYtd = $schoolId ? (float) $pay()->where('paid_at', '>=', $yearStart)->sum('amount') : 0;
        $feesMtd = $schoolId ? (float) $pay()->where('paid_at', '>=', $monthStart)->sum('amount') : 0;
        $invoiceYtd = $schoolId ? Invoice::otherCredits($schoolId, $yearStart) : 0;
        $invoiceMtd = $schoolId ? Invoice::otherCredits($schoolId, $monthStart) : 0;
        $otherYtd = $schoolId ? $this->otherIncomeNet($schoolId, $yearStart) : 0;
        $otherMtd = $schoolId ? $this->otherIncomeNet($schoolId, $monthStart) : 0;
        $admPay = fn () => $this->liveAdmissionPay($schoolId);
        $admissionYtd = $schoolId ? (float) $admPay()->where('paid_at', '>=', $yearStart)->sum('amount') : 0;
        $admissionMtd = $schoolId ? (float) $admPay()->where('paid_at', '>=', $monthStart)->sum('amount') : 0;
        $ytd = $feesYtd + $invoiceYtd + $otherYtd + $admissionYtd;
        $mtd = $feesMtd + $invoiceMtd + $otherMtd + $admissionMtd;
        $structures = $schoolId ? FeeStructure::where('school_id', $schoolId)->get() : collect();
        $feeParts = [
            'Tuition Fee' => (float) $structures->sum('tuition_fee'),
            'Transport Fee' => (float) $structures->sum('transport_fee'),
            'Hostel Fee' => (float) $structures->sum('hostel_fee'),
            'Exam Fee' => (float) $structures->sum('exam_fee'),
            'Library Fee' => (float) $structures->sum('library_fee'),
        ];
        $feeConfigured = array_sum($feeParts);
        $studentRows = $schoolId ? Student::where('school_id', $schoolId)->get() : collect();
        $students = $studentRows->count();
        $paidStudents = $schoolId ? (int) $pay()->distinct('student_id')->count('student_id') : 0;
        $fullyPaid = 0;
        $overdueStudents = 0;
        $overdueAmt = 0.0;
        if ($schoolId) {
            $feeStructures = $this->fees->structures($schoolId);
            $paidMap = $this->fees->paidByStudent($schoolId);
            foreach ($studentRows as $s) {
                $snap = $this->fees->snapshot($s, $feeStructures, (float) ($paidMap[$s->id] ?? 0));
                if ($snap['status'] === 'paid') {
                    $fullyPaid++;
                } elseif (in_array($snap['status'], ['arrears', 'partial'], true)) {
                    $overdueStudents++;
                    $overdueAmt += max(0, (float) $snap['balance']);
                }
            }
        }
        $pendingEnroll = $schoolId ? studentEnrollDetails::where('status', 'pending')->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))->count() : 0;
        $admissionExpected = $schoolId ? (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0) : 0;
        $admissionCollected = $schoolId ? (float) $admPay()->whereNotNull('student_enroll_detail_id')->sum('amount') : 0;
        $admissionPaidMap = $schoolId
            ? $admPay()->whereNotNull('student_enroll_detail_id')->selectRaw('student_enroll_detail_id, SUM(amount) as total')->groupBy('student_enroll_detail_id')->pluck('total', 'student_enroll_detail_id')
            : collect();
        $admissionUnpaid = ($schoolId && $admissionExpected > 0)
            ? $this->interviewApplicants($schoolId)->filter(fn ($a) => (float) ($admissionPaidMap[$a->id] ?? 0) + 0.009 < $admissionExpected)->count()
            : 0;
        $matched = $schoolId ? (int) $pay()->whereNotNull('reference')->where('reference', '!=', '')->count() : 0;
        $payCount = $schoolId ? (int) $pay()->count() : 0;
        $unmatched = max(0, $payCount - $matched);
        $pendingAmt = max(0, $feeConfigured - $feesYtd);
        $efficiency = $feeConfigured > 0 ? round(($feesYtd / $feeConfigured) * 100, 1) : ($feesYtd > 0 ? 100 : 0);
        $reconPct = $payCount > 0 ? (int) round(($matched / $payCount) * 100) : 0;

        $trend = [];
        $trendMax = 1;
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $total = $schoolId
                ? (float) $pay()->whereBetween('paid_at', [$start, $end])->sum('amount')
                    + Invoice::otherCredits($schoolId, $start, $end)
                    + $this->otherIncomeNet($schoolId, $start, $end)
                    + (float) $admPay()->whereBetween('paid_at', [$start, $end])->sum('amount')
                : 0;
            $trend[] = ['label' => $start->format('M'), 'total' => $total];
            $trendMax = max($trendMax, $total);
        }

        $units = $structures->map(function ($f) use ($feesYtd, $feeConfigured) {
            $expected = (float) $f->tuition_fee + (float) $f->transport_fee + (float) $f->hostel_fee + (float) $f->library_fee + (float) $f->exam_fee;
            $share = $feeConfigured > 0 ? $feesYtd * ($expected / $feeConfigured) : 0;
            $eff = $expected > 0 ? round(($share / $expected) * 100, 1) : 0;
            return [
                'name' => $f->for ?: ('Structure #'.$f->id),
                'expected' => $expected,
                'collected' => $share,
                'efficiency' => $eff,
                'variance' => $share - $expected,
            ];
        });

        $recentFees = $schoolId
            ? FeePayment::with('student')->where('school_id', $schoolId)->latest('paid_at')->limit(8)->get()->map(fn ($p) => (object) [
                'id' => 'F'.$p->id,
                'paid_at' => $p->paid_at,
                'party' => trim(($p->student->fname ?? '').' '.($p->student->lname ?? '')) ?: 'Student',
                'category' => $p->invoice_id ? 'Invoice (fee)' : 'Fee',
                'amount' => $p->amount,
                'mode' => $p->payment_method,
                'url' => route('accounting.feeCollection'),
            ])
            : collect();
        $recentInv = $schoolId
            ? BankTransaction::where('school_id', $schoolId)->where('source', 'invoice')->where('type', 'credit')->latest('occurred_at')->limit(8)->get()->map(function ($t) {
                $inv = Invoice::find($t->source_id);

                return (object) [
                    'id' => 'I'.$t->id,
                    'paid_at' => $t->occurred_at,
                    'party' => $inv?->partyName() ?: 'Invoice',
                    'category' => 'Invoice',
                    'amount' => $t->amount,
                    'mode' => 'invoice',
                    'url' => route('accounting.invoiceManagement'),
                ];
            })
            : collect();
        $otherVoidIds = $schoolId
            ? BankTransaction::where('school_id', $schoolId)->where('source', 'other_income')->where('type', 'debit')->whereNotNull('source_id')->pluck('source_id')
            : collect();
        $otherIncomes = $schoolId
            ? BankTransaction::where('school_id', $schoolId)->where('source', 'other_income')->where('type', 'credit')->latest('occurred_at')->limit(20)->get()
            : collect();
        $recentOther = $otherIncomes->take(8)->map(fn ($t) => (object) [
            'id' => 'O'.$t->id,
            'paid_at' => $t->occurred_at,
            'party' => $t->description ?: 'Other income',
            'category' => 'Other',
            'amount' => $t->amount,
            'mode' => $t->reference ?: 'cash/bank',
            'url' => route('accounting.incomeManagement'),
            'voided' => $otherVoidIds->contains($t->id),
        ]);
        $recentAdm = $schoolId
            ? AdmissionPayment::with(['applicant.studentEnrollment'])->where('school_id', $schoolId)->latest('paid_at')->limit(8)->get()->map(fn ($p) => (object) [
                'id' => 'A'.$p->id,
                'paid_at' => $p->paid_at,
                'party' => $p->applicant ? $this->applicantName($p->applicant) : 'Applicant',
                'category' => 'Admission',
                'amount' => $p->amount,
                'mode' => $p->payment_method,
                'url' => route('accounting.enrollmentIncome'),
            ])
            : collect();
        $recent = $recentFees->concat($recentInv)->concat($recentOther)->concat($recentAdm)->sortByDesc('paid_at')->take(8)->values();
        $accounts = $schoolId
            ? BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get()
            : collect();

        $lowUnits = $units->where('efficiency', '<', 80)->count();

        return view('AccountantPanel.income.income', compact(
            'schoolId', 'ytd', 'mtd', 'feeParts', 'feeConfigured', 'students', 'paidStudents',
            'pendingEnroll', 'matched', 'unmatched', 'pendingAmt', 'efficiency', 'reconPct',
            'trend', 'trendMax', 'units', 'recent', 'lowUnits', 'payCount', 'feesYtd', 'invoiceYtd', 'otherYtd', 'otherMtd', 'accounts',
            'otherIncomes', 'otherVoidIds', 'admissionYtd', 'admissionMtd', 'admissionExpected', 'admissionCollected', 'admissionUnpaid',
            'fullyPaid', 'overdueStudents', 'overdueAmt'
        ));
    }

    public function storeOtherIncome(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $data = $request->validate([
            'kind' => 'required|in:donation,grant,other',
            'amount' => 'required|numeric|min:0.01',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'occurred_at' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);
        $account = BankAccount::where('school_id', $schoolId)->findOrFail($data['bank_account_id']);
        $label = ucfirst($data['kind']);
        $this->ledger->post($schoolId, $account, 'credit', (float) $data['amount'], [
            'description' => trim($label.($data['notes'] ? ': '.$data['notes'] : '')),
            'source' => 'other_income',
            'occurred_at' => $data['occurred_at'],
        ]);

        return back()->with('success', $label.' recorded.');
    }

    public function voidOtherIncome(Request $request, BankTransaction $txn)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        abort_unless((int) $txn->school_id === (int) $schoolId && $txn->source === 'other_income' && $txn->type === 'credit', 404);
        $data = $request->validate(['reason' => 'required|string|max:255']);
        if (BankTransaction::where('source', 'other_income')->where('type', 'debit')->where('source_id', $txn->id)->exists()) {
            return back()->with('error', 'Already voided.');
        }
        $account = BankAccount::where('school_id', $schoolId)->findOrFail($txn->bank_account_id);
        $amt = (float) $txn->amount;
        if ($account->balance() + 0.009 < $amt) {
            throw ValidationException::withMessages(['reason' => 'Insufficient balance on '.$account->name.'.']);
        }
        $this->ledger->post($schoolId, $account, 'debit', $amt, [
            'description' => 'Void: '.$data['reason'],
            'source' => 'other_income',
            'source_id' => $txn->id,
            'occurred_at' => $txn->occurred_at,
            'reference' => 'VOID-'.$txn->id,
        ]);

        return back()->with('success', 'Other income voided.');
    }

    private function voidedAdmissionIds(int $schoolId)
    {
        return BankTransaction::where('school_id', $schoolId)
            ->where('source', 'admission_payment')
            ->where('type', 'debit')
            ->pluck('source_id');
    }

    private function liveAdmissionPay(int $schoolId)
    {
        return AdmissionPayment::where('school_id', $schoolId)->whereNotIn('id', $this->voidedAdmissionIds($schoolId));
    }

    private function interviewApplicants(int $schoolId)
    {
        return studentEnrollDetails::with(['studentEnrollment.parentEnrollment'])
            ->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('status', ['pending', 'approved'])
            ->get()
            ->sortBy(fn ($d) => strtolower($this->applicantName($d)))
            ->values();
    }

    private function applicantName($detail): string
    {
        $s = $detail->studentEnrollment;

        return trim(implode(' ', array_filter([$s->fname ?? null, $s->mname ?? null, $s->lname ?? null])));
    }

    private function csvNorm(?string $v): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $v)));
    }

    private function csvPhone(?string $v): string
    {
        return preg_replace('/\D+/', '', (string) $v) ?? '';
    }

    private function csvNamesMatch($detail, array $d): bool
    {
        $s = $detail->studentEnrollment;
        $p = $s?->parentEnrollment;
        $pairs = [
            [$d['student_fname'] ?? '', $s->fname ?? ''],
            [$d['student_mname'] ?? '', $s->mname ?? ''],
            [$d['student_lname'] ?? '', $s->lname ?? ''],
            [$d['parent_fname'] ?? '', $p->fname ?? ''],
            [$d['parent_mname'] ?? '', $p->mname ?? ''],
            [$d['parent_lname'] ?? '', $p->lname ?? ''],
        ];
        if ($this->csvNorm($pairs[0][0]) === '' && $this->csvNorm($pairs[2][0]) === '' && $this->csvNorm($pairs[3][0]) === '' && $this->csvNorm($pairs[5][0]) === '') {
            return false;
        }
        foreach ($pairs as [$csv, $db]) {
            if ($this->csvNorm($csv) !== $this->csvNorm($db)) {
                return false;
            }
        }

        return true;
    }

    private function csvContactFilter($rows, array $d)
    {
        $email = $this->csvNorm($d['email'] ?? '');
        $phone = $this->csvPhone($d['phone'] ?? '');
        if ($email === '' && $phone === '') {
            return collect();
        }

        return $rows->filter(function ($a) use ($email, $phone) {
            $p = $a->studentEnrollment?->parentEnrollment;
            if ($email !== '' && $this->csvNorm($p->email ?? '') !== $email) {
                return false;
            }
            if ($phone !== '' && $this->csvPhone($p->phone ?? '') !== $phone) {
                return false;
            }

            return true;
        })->values();
    }

    private function findInterviewApplicant(int $schoolId, array $d): ?studentEnrollDetails
    {
        $pool = $this->interviewApplicants($schoolId);
        $named = $pool->filter(fn ($a) => $this->csvNamesMatch($a, $d))->values();
        if ($named->count() === 1) {
            return $named->first();
        }
        $hits = $this->csvContactFilter($named->count() > 1 ? $named : $pool, $d);

        return $hits->count() === 1 ? $hits->first() : null;
    }

    private function otherIncomeNet(int $schoolId, $from, $to = null): float
    {
        $q = BankTransaction::where('school_id', $schoolId)->where('source', 'other_income');
        if ($to) {
            $q->whereBetween('occurred_at', [$from, $to]);
        } else {
            $q->where('occurred_at', '>=', $from);
        }
        $credits = (float) (clone $q)->where('type', 'credit')->sum('amount');
        $debits = (float) (clone $q)->where('type', 'debit')->sum('amount');

        return round($credits - $debits, 2);
    }
}