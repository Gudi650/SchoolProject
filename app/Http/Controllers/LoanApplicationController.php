<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\LoanApplication;
use App\Models\LoanConfigurations;
use App\Models\PayrollChange;
use App\Models\PayrollConfigurations;
use App\Models\PayrollRun;
use App\Models\LoanType;
use App\Services\AccountantContextService;
use App\Services\BankingLedgerService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoanApplicationController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private AccountantContextService $accountantContext,
        private BankingLedgerService $ledger,
    ) {
    }

    //function to show teacher loan proposals/progress page
    public function proposals()
    {
        $user = Auth::user();

        if (!$user) {
            return back()->with('error', 'You must be logged in to view loan proposals.');
        }

        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing for this account.');
        }

        // Fetch this user's loan applications and include loan type for display
        $loanApplications = LoanApplication::with('loanType')
            ->where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->latest()
            ->get();

        return redirect()->route('teacher.loans');
    }

    //function to show the loan application necessecities in the model
    function show()
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing for this account.');
        }

        $loanTypes = LoanType::where('school_id', $schoolId)->where('status', 'active')->get();
        $loanApplications = LoanApplication::with('loanType')
            ->where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->latest()
            ->get();
        $openLoan = $loanApplications->first(fn ($loan) => in_array($loan->status, ['pending', 'under_review', 'approved', 'disbursed', 'active'], true));

        return view('TeacherPanel.loan.dashboard', [
            'loanTypes' => $loanTypes,
            'loanApplications' => $loanApplications,
            'openLoan' => $openLoan,
            'canApply' => !$openLoan && $loanTypes->isNotEmpty(),
        ]);
    }

    public function track()
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);
        abort_if(!$schoolId, 403);

        $loans = LoanApplication::with('loanType')
            ->where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['disbursed', 'active', 'completed'])
            ->latest('disbursed_at')
            ->get();
        $open = $loans->whereIn('status', ['disbursed', 'active']);
        $next = $open->first();
        $nextRow = $next ? collect($next->schedule())->first(fn ($row) => $row['status'] !== 'paid') : null;

        return view('TeacherPanel.loan.trackloan', [
            'loans' => $loans,
            'outstanding' => $open->sum(fn ($loan) => $loan->remaining()),
            'paid' => $loans->sum('total_paid'),
            'activeCount' => $open->count(),
            'nextAmount' => $nextRow['due'] ?? 0,
            'nextDate' => $nextRow['date'] ?? null,
            'installmentsLeft' => $next ? collect($next->schedule())->where('status', '!=', 'paid')->count() : 0,
        ]);
    }



    //function to store the loan application to the db after the user submits the loan application form
    public function store(Request $request)
    {
        // VALIDATE ALL USER INPUT
        $validated = $request->validate([
            'loan_type_id' => 'required|exists:loan_types,id',
            'amount' => 'required|numeric|min:1',
            'duration_months' => 'required|integer|min:1',
            'purpose' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // GET AUTHENTICATED USER
        $user = Auth::user();
        if (!$user) {
            return back()->with('error', 'You must be logged in to apply for a loan.')->withInput();
        }

        // RESOLVE SCHOOL ID
        // Try user->school_id first, then check if user is a teacher and get from teacher table
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing for this account.')->withInput();
        }

        //SECURITY CHECK - FETCH LOAN TYPE WITH SCHOOL VALIDATION
        // This prevents users from applying for loan types from other schools
        $loanType = LoanType::where('id', $validated['loan_type_id'])
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->first();
        if (!$loanType) {
            return back()->with('error', 'Select an active loan type.')->withInput();
        }

        $openExists = LoanApplication::where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'disbursed', 'active'])
            ->exists();
        if ($openExists) {
            return back()->with('error', 'You already have an open loan.')->withInput();
        }

        $amount = (float) $validated['amount'];
        $duration = (int) $validated['duration_months'];
        if ($amount > (float) $loanType->max_amount) {
            return back()->with('error', 'Amount exceeds the maximum for this loan type.')->withInput();
        }
        if ($duration > (int) $loanType->duration_months) {
            return back()->with('error', 'Duration exceeds the maximum for this loan type.')->withInput();
        }

        $teacherz = $user->teachers()->first();
        $basicSalary = $teacherz ? (float) $teacherz->payrollConfigurations()->value('base_salary') : 0;
        $settings = LoanConfigurations::where('school_id', $schoolId)->first();
        $multiplier = (float) ($settings->max_loan_multiplier ?? 3);
        if ($basicSalary <= 0 || $amount > ($basicSalary * $multiplier)) {
            return back()->with('error', 'Amount exceeds the allowed salary limit.')->withInput();
        }

        // Extract loan type details
        $interestRate = (float) $loanType->interest_rate;

        //GENERATE UNIQUE LOAN REFERENCE
        //Format: LN-20260402-ABC123
        do {
            $loanReference = 'LN-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        } while (LoanApplication::where('loan_reference', $loanReference)->exists());

        // CALCULATE FINANCIAL DETAILS
        // Calculate how much interest the borrower will pay
        $totalInterest = round(($amount * $interestRate / 100) * ($duration / 12), 2);
        
        // Total amount to repay = Principal + Interest
        $totalRepayment = $amount + $totalInterest;
        
        // Calculate what the borrower pays each month
        $monthlyInstallment = round($totalRepayment / $duration, 2);

        // FETCH SCHOOL LOAN SETTINGS FOR PAYE CALCULATION
        // Settings contain the minimum interest rate (BOT rate) set by school
        $minRate = $settings->min_interest_rate ?? 5.75; // Fallback to 5.75% if not set

        // DETERMINE IF PAYE (TAX BENEFIT) APPLIES
        // PAYE applies if either trigger condition is true:
        // Trigger A: Loan interest rate is BELOW the minimum rate (fringe benefit)
        // Trigger B: Loan amount is > 3x salary AND duration > 12 months (large loan)
        $payeTriggerA = $interestRate < $minRate;
        $payeTriggerB = ($amount > ($basicSalary * 3)) && ($duration > 12);
        $payeApplicable = $payeTriggerA || $payeTriggerB;

        // CALCULATE PAYE BENEFITS (if applicable)
        // PAYE benefit = Difference between minimum rate and actual rate
        if ($payeApplicable) {

            // Interest if loan were at minimum rate (what it could have been)
            $benefitInterest = ($amount * $minRate / 100);
            
            // Actual interest charged
            $actualInterest = ($amount * $interestRate / 100);
            
            // Annual benefit = the tax-free value difference
            //inside the abs ensure it gives out a positive value even if the actual interest is higher than the benefit interest
            $annualBenefit = abs($benefitInterest - $actualInterest);
           
            // Monthly benefit spread over 12 months
            $monthlyBenefit = $annualBenefit / 12;
            
            // Store benefits as positive value (safety net: max ensures no negative values)
            $payeBenefitAnnual = abs(round($annualBenefit, 2));
            $payeBenefitMonthly = abs(round($monthlyBenefit, 2));

        } else {
            $payeBenefitAnnual = null;
            $payeBenefitMonthly = null;
        }

        //HANDLE FILE ATTACHMENT (IF PROVIDED)
        $attachmentPath = null;
        $attachmentOriginalName = null;

        if ($request->hasFile('attachment')) {
            $attachmentFile = $request->file('attachment');
            $attachmentPath = $attachmentFile->store('loan-applications', 'public');
            $attachmentOriginalName = $attachmentFile->getClientOriginalName();
        }

        //SAVE LOAN APPLICATION TO DATABASE
        LoanApplication::create([
            // Reference & IDs
            'loan_reference' => $loanReference,
            'school_id' => $schoolId,
            'user_id' => $user->id,
            'loan_type_id' => $validated['loan_type_id'],

            // Basic Details
            'amount' => $amount,
            'duration_months' => $duration,
            'purpose' => $validated['purpose'] ?? null,
            'attachment' => $attachmentPath,
            'attachment_original_name' => $attachmentOriginalName,

            // Financial Calculations
            'interest_rate' => $interestRate,
            'total_interest' => $totalInterest,
            'total_repayment' => $totalRepayment,
            'monthly_installment' => $monthlyInstallment,

            // PAYE (Tax Benefit) Details
            'paye_applicable' => $payeApplicable,
            'paye_benefit_annual' => $payeBenefitAnnual,
            'paye_benefit_monthly' => $payeBenefitMonthly,

            // Status (newly created applications start as pending)
            'status' => 'pending',
        ]);

        //RETURN SUCCESS MESSAGE
        return back()->with('success', 'Loan application submitted successfully.');
    }

    // Function to show accountant proposals/management page with all loan applications
    public function accountantProposals()
    {
        $schoolId = $this->teacherContext->resolveSchoolId(Auth::user());

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        // Fetch all loan applications for this school, grouped and ordered by status
        $allLoans = LoanApplication::with(['user', 'loanType'])
            ->where('school_id', $schoolId)
            ->orderByRaw("FIELD(status, 'pending', 'under_review', 'approved', 'rejected', 'disbursed', 'active', 'completed')")
            ->latest('created_at')
           ->get();

        // Group loans by status// for easier counting
        //$us-> = 100;

        $pendingCount = $allLoans->where('status', 'pending')->count();

        $underReviewCount = $allLoans->where('status', 'under_review')->count();

        $approvedCount = $allLoans->where('status', 'approved')->count();

        $rejectedCount = $allLoans->where('status', 'rejected')->count();

        // Calculate totals for metric cards
        $totalApplications = $allLoans->count();
        
        $totalApprovedAmount = $allLoans->where('status', 'approved')->sum('amount');

        return view('AccountantPanel.Loans.proposals', [
            'allLoans' => $allLoans,
            'pendingCount' => $pendingCount,
            'underReviewCount' => $underReviewCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'totalApplications' => $totalApplications,
            'totalApprovedAmount' => $totalApprovedAmount,
        ]);
    }

    // Function to change a pending loan application status to under review in the accountant panel
    public function moveToUnderReview($loanId)
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        $loan = LoanApplication::where('id', $loanId)
            ->where('school_id', $schoolId)
            ->first();

        if (!$loan) {
            return back()->with('error', 'Loan application not found.');
        }

        if ($loan->status !== 'pending') {
            return back()->with('error', 'Only pending applications can be moved to under review.');
        }

        $loan->status = 'under_review';
        $loan->save();

        return back()->with('success', 'Loan application moved to under review.');
    }

    // Function to approve an under review loan application in the accountant panel
    public function moveToApproved($loanId)
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        $loan = LoanApplication::where('id', $loanId)
            ->where('school_id', $schoolId)
            ->first();

        if (!$loan) {
            return back()->with('error', 'Loan application not found.');
        }

        if ($loan->status !== 'under_review') {
            return back()->with('error', 'Only under review applications can be approved.');
        }

        $loan->status = 'approved';
        //$loan->approved_by = $user?->id;
        $loan->approved_at = now();
        $loan->rejected_by = null;
        $loan->rejected_at = null;
        $loan->save();

        return back()->with('success', 'Loan application approved successfully.');
    }

    // Function to reject an under review loan application in the accountant panel
    public function moveToRejected($loanId)
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        $loan = LoanApplication::where('id', $loanId)
            ->where('school_id', $schoolId)
            ->first();

        if (!$loan) {
            return back()->with('error', 'Loan application not found.');
        }

        if ($loan->status !== 'under_review') {
            return back()->with('error', 'Only under review applications can be rejected.');
        }

        $loan->status = 'rejected';
        //$loan->rejected_by = $user?->id;
        $loan->rejected_at = now();
        $loan->approved_by = null;
        $loan->approved_at = null;
        $loan->save();

        return back()->with('success', 'Loan application rejected successfully.');
    }

    // Function to show accountant disbursements page
    public function accountantDisbursements()
    {
        $schoolId = $this->teacherContext->resolveSchoolId(Auth::user());

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        // Fetch approved loans waiting for disbursement
        $approvedLoans = LoanApplication::with(['user', 'loanType'])
            ->where('school_id', $schoolId)
            ->where('status', 'approved')
            ->latest('created_at')
            ->get();


        // Fetch recently disbursed loans (disbursed and active)
        $recentDisbursements = LoanApplication::with(['user', 'loanType', 'disbursementAccount'])
            ->where('school_id', $schoolId)
            ->whereIn('status', ['disbursed', 'active', 'completed'])
            ->latest('disbursed_at')
            ->limit(20)
            ->get();

        // Calculate metrics
        $approvedQueue = $approvedLoans->count();
        $disbursedToday = $recentDisbursements->where('status', 'disbursed')
            ->filter(function ($loan) {
                return $loan->disbursed_at && $loan->disbursed_at->isToday();
            })->count();

        $disbursedTodayAmount = $recentDisbursements->where('status', 'disbursed')
            ->filter(function ($loan) {
                return $loan->disbursed_at && $loan->disbursed_at->isToday();
            })->sum('amount');

        $accounts = BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get();

        return view('AccountantPanel.Loans.disbursements', [
            'approvedLoans' => $approvedLoans,
            'recentDisbursements' => $recentDisbursements,
            'approvedQueue' => $approvedQueue,
            'disbursedToday' => $disbursedToday,
            'disbursedTodayAmount' => $disbursedTodayAmount,
            'accounts' => $accounts,
        ]);
    }

    // Function to disburse an approved loan and create payroll change entry
    public function moveToDisbursed(Request $request, $loanId)
    {
        $user = Auth::user();
        $schoolId = $this->teacherContext->resolveSchoolId($user);

        if (!$schoolId) {
            return back()->with('error', 'School information is missing.');
        }

        $loan = LoanApplication::with('user')
            ->where('id', $loanId)
            ->where('school_id', $schoolId)
            ->first();

        if (!$loan) {
            return back()->with('error', 'Loan application not found.');
        }

        if ($loan->status !== 'approved') {
            return back()->with('error', 'Only approved loans can be disbursed.');
        }

        $validated = $request->validate([
            'payment_method' => 'required|in:cash,mobile,bank',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:100',
        ]);
        $kind = $this->ledger->kindForMethod($validated['payment_method']);
        $account = BankAccount::where('school_id', $schoolId)
            ->where('kind', $kind)
            ->where('id', $validated['bank_account_id'])
            ->first();
        if (! $account) {
            return back()->withErrors(['bank_account_id' => 'Select an account that matches this payment method.']);
        }

        $teacher = $loan->user?->teachers()->where('school_id', $schoolId)->latest('id')->first();

        if (!$teacher) {
            return back()->with('error', 'No teacher profile found for this loan applicant.');
        }

        $payrollConfig = PayrollConfigurations::where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->latest('id')
            ->first();

        if (!$payrollConfig) {
            return back()->with('error', 'No payroll configuration found for this loan applicant.');
        }

        if (!$loan->repayment_start_date) {
            $loan->repayment_start_date = now()->toDateString();
        }

        $fringeBenefitValue = (float) ($loan->paye_benefit_monthly ?? 0);
        $fringeBenefitAmount = abs($fringeBenefitValue);
        $fringeBenefitEffect = null;

        if ($loan->paye_applicable && $fringeBenefitAmount > 0) {
            $fringeBenefitEffect = $fringeBenefitValue < 0 ? 'deduction' : 'allowance';
        }

        $remainingBalance = max(0, round((float) ($loan->total_repayment ?? 0) - (float) ($loan->total_paid ?? 0), 2));

        DB::transaction(function () use ($loan, $schoolId, $payrollConfig, $remainingBalance, $fringeBenefitAmount, $fringeBenefitEffect, $user, $account, $validated) {
        PayrollChange::updateOrCreate(
            [
                'loan_application_id' => $loan->id,
            ],
            [
                'school_id' => $schoolId,
                'payroll_configuration_id' => $payrollConfig->id,
                'adjustment_type' => 'loan_repayment',
                'loan_installment_amount' => (float) ($loan->monthly_installment ?? 0),
                'loan_remaining_balance' => $remainingBalance,
                'loan_total_applied' => (float) ($loan->total_paid ?? 0),
                'has_fringe_benefit' => (bool) ($loan->paye_applicable && $fringeBenefitAmount > 0),
                'fringe_benefit_amount' => $fringeBenefitAmount,
                'fringe_benefit_effect' => $fringeBenefitEffect,
                'calculation_mode' => 'fixed_amount',
                'manual_amount' => 0,
                'manual_rate' => null,
                'manual_effect' => null,
                'start_date' => $loan->repayment_start_date,
                'end_date' => null,
                'stop_on_zero_balance' => true,
                'priority' => 100,
                'status' => 'active',
                'last_applied_at' => null,
                'source_reference' => $loan->loan_reference,
                'notes' => 'Auto-created on loan disbursement.',
                'created_by' => $user?->id,
            ]
        );

        $loan->status = 'disbursed';
        $loan->disbursed_at = now();
        $loan->disbursed_by = $user?->id;
        $loan->disbursement_method = $validated['payment_method'];
        $loan->disbursement_account_id = $account->id;
        $loan->save();

        $this->ledger->post($schoolId, $account, 'debit', (float) $loan->amount, [
            'description' => 'Loan disbursement '.$loan->loan_reference,
            'reference' => $validated['reference'] ?? $loan->loan_reference,
            'source' => 'loan_disbursement',
            'source_id' => $loan->id,
            'occurred_at' => now(),
        ]);
        });

        return back()->with('success', 'Loan disbursed, payroll change created, and bank/cash updated.');
    }

    public function accountantRepayments()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $loans = LoanApplication::with(['user', 'loanType'])
            ->where('school_id', $schoolId)
            ->whereIn('status', ['disbursed', 'active', 'completed'])
            ->latest('disbursed_at')
            ->get();

        return view('AccountantPanel.Loans.repayments', compact('loans'));
    }

    public function accountantRepaymentShow(int $loan)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $loan = LoanApplication::with(['user', 'loanType'])
            ->where('school_id', $schoolId)
            ->findOrFail($loan);
        abort_unless(in_array($loan->status, ['disbursed', 'active', 'completed'], true), 404);
        $accounts = BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get();
        $schedule = $loan->schedule();
        $change = PayrollChange::where('loan_application_id', $loan->id)
            ->where('adjustment_type', 'loan_repayment')
            ->latest('id')
            ->first();
        $payrollPendingThisMonth = $change && ! PayrollRun::where('school_id', $schoolId)
            ->where('payroll_configuration_id', $change->payroll_configuration_id)
            ->whereDate('pay_period_start', now()->startOfMonth()->toDateString())
            ->whereDate('pay_period_end', now()->endOfMonth()->toDateString())
            ->whereIn('status', ['processed', 'paid'])
            ->exists();

        return view('AccountantPanel.Loans.repay', compact('loan', 'accounts', 'schedule', 'payrollPendingThisMonth'));
    }

    public function accountantRepaymentStore(Request $request, int $loan)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $loan = LoanApplication::where('school_id', $schoolId)->findOrFail($loan);
        abort_unless(in_array($loan->status, ['disbursed', 'active'], true), 403, 'This loan is not open for repayment.');

        $remaining = $loan->remaining();
        abort_if($remaining <= 0.009, 422, 'Loan is already paid.');

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.$remaining,
            'payment_method' => 'required|in:cash,mobile,bank',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'paid_at' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $kind = $this->ledger->kindForMethod($validated['payment_method']);
        $account = BankAccount::where('school_id', $schoolId)
            ->where('kind', $kind)
            ->where('id', $validated['bank_account_id'])
            ->first();
        if (! $account) {
            return back()->withErrors(['bank_account_id' => 'Select an account that matches this payment method.'])->withInput();
        }

        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($loan, $schoolId, $account, $amount, $validated) {
            $loan->total_paid = round((float) $loan->total_paid + $amount, 2);
            $loan->status = $loan->remaining() <= 0.009 ? 'completed' : 'active';
            $loan->save();

            $change = PayrollChange::where('loan_application_id', $loan->id)
                ->where('adjustment_type', 'loan_repayment')
                ->latest('id')
                ->first();
            if ($change) {
                $change->loan_total_applied = (float) $loan->total_paid;
                $change->loan_remaining_balance = $loan->remaining();
                if ($change->stop_on_zero_balance && $change->loan_remaining_balance <= 0.009) {
                    $change->status = 'completed';
                }
                $change->save();
            }

            $this->ledger->post($schoolId, $account, 'credit', $amount, [
                'description' => 'Loan repayment '.$loan->loan_reference,
                'reference' => $validated['reference'] ?? $loan->loan_reference,
                'source' => 'loan_repayment',
                'source_id' => $loan->id,
                'occurred_at' => $validated['paid_at'],
            ]);
        });

        return redirect()
            ->route('accounting.loanRepayments.show', $loan->id)
            ->with('success', 'Repayment recorded.');
    }
}
