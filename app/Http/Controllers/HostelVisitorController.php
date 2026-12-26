<?php

namespace App\Http\Controllers;

use App\Models\HostelAllocation;
use App\Models\HostelVisitor;
use App\Models\Student;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelVisitorController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index()
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $visitors = HostelVisitor::with('student')
            ->where('school_id', $schoolId)
            ->whereDate('checked_in_at', today())
            ->latest('checked_in_at')
            ->get();

        $residentIds = HostelAllocation::where('school_id', $schoolId)
            ->whereIn('status', ['reserved', 'checked_in'])
            ->pluck('student_id');

        $students = Student::where('school_id', $schoolId)
            ->when($residentIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $residentIds))
            ->orderBy('fname')
            ->get();

        $onSite = $visitors->whereNull('checked_out_at')->count();
        $left = $visitors->whereNotNull('checked_out_at')->count();

        return view('HostelPanel.visitors', compact('visitors', 'students', 'onSite', 'left'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:120'],
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        HostelVisitor::create([
            ...$validated,
            'school_id' => $schoolId,
            'checked_in_at' => now(),
        ]);

        return redirect()->route('hostel.visitors')->with('status', 'Visitor logged.');
    }

    public function checkout(HostelVisitor $visitor)
    {
        abort_unless($visitor->school_id === $this->accountantContext->requireSchoolId(), 404);

        if (!$visitor->checked_out_at) {
            $visitor->update(['checked_out_at' => now()]);
        }

        return redirect()->route('hostel.visitors')->with('status', 'Visitor checked out.');
    }
}
