<?php

namespace App\Http\Controllers;

use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\Student;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HostelAllocationController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $allocations = HostelAllocation::with(['student', 'bed.room.building'])
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'checked_out')
            ->when($status !== '' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('student', function ($s) use ($search) {
                    $s->where('fname', 'like', "%{$search}%")
                        ->orWhere('lname', 'like', "%{$search}%")
                        ->orWhere('mname', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        $allocatedIds = HostelAllocation::where('school_id', $schoolId)
            ->whereIn('status', ['reserved', 'checked_in'])
            ->pluck('student_id');

        $students = Student::where('school_id', $schoolId)
            ->whereNotIn('id', $allocatedIds)
            ->orderBy('fname')
            ->get();

        $beds = HostelBed::with('room.building')
            ->where('status', 'vacant')
            ->whereHas('room', fn ($q) => $q->where('school_id', $schoolId)->where('status', '!=', 'maintenance'))
            ->get()
            ->sortBy(fn ($bed) => $bed->room->building->code.'-'.$bed->room->room_number.'-'.$bed->bed_number)
            ->values();

        return view('HostelPanel.allocations', compact('allocations', 'students', 'beds', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $validated = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'hostel_bed_id' => ['required', 'exists:hostel_beds,id'],
        ]);

        $student = Student::where('school_id', $schoolId)->findOrFail($validated['student_id']);
        $bed = HostelBed::with('room.building')->findOrFail($validated['hostel_bed_id']);

        if ($bed->room->school_id !== $schoolId) {
            abort(404);
        }

        $needed = strtolower($student->gender) === 'female' ? 'girls' : 'boys';
        if ($bed->room->building->gender !== $needed) {
            return back()->withErrors(['hostel_bed_id' => 'Student gender must match the building.'])->withInput();
        }

        if ($bed->status !== 'vacant' || $bed->room->status === 'maintenance') {
            return back()->withErrors(['hostel_bed_id' => 'That bed is not vacant.'])->withInput();
        }

        $already = HostelAllocation::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->whereIn('status', ['reserved', 'checked_in'])
            ->exists();

        if ($already) {
            return back()->withErrors(['student_id' => 'This student already has a bed.'])->withInput();
        }

        DB::transaction(function () use ($schoolId, $student, $bed) {
            HostelAllocation::create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'hostel_bed_id' => $bed->id,
                'status' => 'reserved',
                'allocated_at' => now(),
            ]);
            $bed->update(['status' => 'reserved']);
        });

        return redirect()->route('hostel.allocations')->with('status', 'Bed allocated.');
    }
}
