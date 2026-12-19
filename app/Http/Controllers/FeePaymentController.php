<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\FeePayment;
use App\Models\School;
use App\Models\Student;
use App\Services\AccountantContextService;
use App\Services\BankingLedgerService;
use App\Services\StudentFeeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeePaymentController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private BankingLedgerService $ledger,
        private StudentFeeService $fees,
    ) {
    }

    public function index()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $monthStart = now()->startOfMonth();

        $payments = FeePayment::with('student')
            ->where('school_id', $schoolId)
            ->latest('paid_at')
            ->limit(50)
            ->get();

        $students = Student::where('school_id', $schoolId)
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();

        $structures = $this->fees->structures($schoolId);
        $paidMap = $this->fees->paidByStudent($schoolId);
        $balances = $students->mapWithKeys(function (Student $s) use ($structures, $paidMap) {
            $snap = $this->fees->snapshot($s, $structures, (float) ($paidMap[$s->id] ?? 0));

            return [$s->id => $snap];
        });

        $stats = [
            'monthTotal' => (float) FeePayment::where('school_id', $schoolId)->where('paid_at', '>=', $monthStart)->sum('amount'),
            'todayTotal' => (float) FeePayment::where('school_id', $schoolId)->whereDate('paid_at', today())->sum('amount'),
            'count' => FeePayment::where('school_id', $schoolId)->count(),
        ];

        $accounts = BankAccount::where('school_id', $schoolId)->orderBy('kind')->orderBy('name')->get();

        return view('AccountantPanel.fees.feeCollection', compact('schoolId', 'payments', 'students', 'stats', 'accounts', 'balances'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,mobile,bank,cheque',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'paid_at' => 'required|date',
        ]);

        $kind = $this->ledger->kindForMethod($validated['payment_method']);
        $account = BankAccount::where('school_id', $schoolId)
            ->where('kind', $kind)
            ->where('id', $validated['bank_account_id'])
            ->first();

        if (! $account) {
            return back()->withErrors(['bank_account_id' => 'Select an account that matches this payment method.'])->withInput();
        }

        $student = Student::where('id', $validated['student_id'])->where('school_id', $schoolId)->firstOrFail();

        $payment = FeePayment::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'paid_at' => $validated['paid_at'],
            'recorded_by' => Auth::id(),
        ]);

        $this->ledger->postFromFee($schoolId, $payment, $account);

        return redirect()
            ->route('accounting.feeBalances.show', $student->id)
            ->with('success', 'Payment recorded.')
            ->with('receipt_id', $payment->id);
    }

    public function balances()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $students = Student::with('classAvailables')->where('school_id', $schoolId)->orderBy('fname')->orderBy('lname')->get();
        $structures = $this->fees->structures($schoolId);
        $paidMap = $this->fees->paidByStudent($schoolId);
        $rows = $students->map(function (Student $s) use ($structures, $paidMap) {
            return (object) array_merge(
                ['student' => $s],
                $this->fees->snapshot($s, $structures, (float) ($paidMap[$s->id] ?? 0))
            );
        });
        $stats = [
            'students' => $rows->count(),
            'arrears' => $rows->where('status', 'arrears')->count() + $rows->where('status', 'partial')->count(),
            'due' => (float) $rows->sum(fn ($r) => max(0, $r->balance)),
            'collected' => (float) $rows->sum('paid'),
        ];

        return view('AccountantPanel.fees.balances', compact('schoolId', 'rows', 'stats'));
    }

    public function show(int $studentId)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $student = Student::with('classAvailables')->where('school_id', $schoolId)->findOrFail($studentId);
        $snap = $this->fees->snapshot($student);
        $payments = FeePayment::where('school_id', $schoolId)->where('student_id', $student->id)->latest('paid_at')->get();

        return view('AccountantPanel.fees.statement', compact('student', 'snap', 'payments'));
    }

    public function receipt(int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $payment = FeePayment::with('student')->where('school_id', $schoolId)->findOrFail($id);
        abort_unless($payment->student, 404);
        $school = School::find($schoolId);
        $snap = $this->fees->snapshot($payment->student);

        return Pdf::loadView('AccountantPanel.fees.receipt', compact('payment', 'school', 'snap'))
            ->download('receipt-'.$payment->id.'.pdf');
    }
}
