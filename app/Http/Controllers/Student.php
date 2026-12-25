<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Ebook;
use App\Models\ExamResults;
use App\Models\FeePayment;
use App\Models\GeneratedResults;
use App\Services\OpenEbookCatalogService;
use App\Services\ScheduleService;
use App\Services\StudentContextService;
use App\Services\StudentFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Student extends Controller
{
    public function __construct(
        private StudentContextService $studentContext,
        private ScheduleService $schedule,
        private StudentFeeService $fees,
        private OpenEbookCatalogService $ebooks,
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // get the logged-in user
        $user = Auth::user();

        if (!$user) {
            // no authenticated user - show the welcome page without student data
            return view('welcome');
        }

        $student = $this->studentContext->loggedInStudent();
        $student?->loadMissing(['classAvailables', 'parent_data']);

        // retrieve the parents data
        $parent = $student ? $student->parent_data : null;

        // return the view with student data (may be null)
        return view('welcome', compact('student', 'parent'));
    }

    public function showLibrary()
    {
        $student = $this->studentContext->loggedInStudent();
        $visits = 0;
        $borrowed = 0;
        $current = 0;
        $records = collect();

        return view('StudentPanel.library', compact('student', 'visits', 'borrowed', 'current', 'records'));
    }

    public function showFees()
    {
        $student = $this->studentContext->loggedInStudent();
        $snap = ['billed' => 0, 'paid' => 0, 'balance' => 0, 'status' => 'none'];
        $payments = collect();
        if ($student) {
            $snap = $this->fees->snapshot($student);
            $payments = FeePayment::where('school_id', $student->school_id)->where('student_id', $student->id)->latest('paid_at')->get();
        }

        return view('StudentPanel.feespayment', compact('student', 'snap', 'payments'));
    }

    public function showTimetable()
    {
        $student = $this->studentContext->loggedInStudent();
        $className = $student?->classAvailables?->name;
        $scheduleByDay = $student ? $this->schedule->forClass($student) : collect();
        $days = $this->schedule->weekdays();

        return view('StudentPanel.timetable', compact('student', 'className', 'scheduleByDay', 'days'));
    }

    public function showRead(Request $request)
    {
        $this->ebooks->importIfEmpty();

        $level = $request->string('level')->toString() ?: 'all';
        $subject = $request->string('subject')->toString();
        $search = $request->string('q')->toString();

        $apiIds = $search !== '' ? $this->ebooks->searchAndStore($search, $subject, $level) : [];

        $books = Ebook::query()
            ->when($level && $level !== 'all', fn ($q) => $q->whereIn('level', [$level, 'all']))
            ->when($subject !== '', fn ($q) => $q->where('subject', $subject))
            ->when($search !== '', function ($q) use ($search, $apiIds) {
                $q->where(function ($inner) use ($search, $apiIds) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%");
                    if ($apiIds) {
                        $inner->orWhereIn('id', $apiIds);
                    }
                });
            })
            ->orderBy('subject')
            ->orderBy('title')
            ->get()
            ->unique(fn ($book) => $book->source.'|'.mb_strtolower($book->title))
            ->values();

        $subjects = Ebook::query()->select('subject')->distinct()->orderBy('subject')->pluck('subject');

        return view('StudentPanel.read', compact('books', 'subjects', 'level', 'subject', 'search'));
    }

    public function showExamResults()
    {
        $student = $this->studentContext->loggedInStudent();
        $terms = [];
        $currentTerm = null;
        $previousTerm = null;

        if ($student) {
            $grouped = ExamResults::with('availablesubject')
                ->where('student_id', $student->id)
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('TermName')
                ->sortByDesc(fn ($rows) => $rows->max('created_at'));

            $generated = GeneratedResults::where('student_id', $student->id)
                ->latest('exam_date')
                ->first();

            $classSize = $generated
                ? GeneratedResults::where('class_id', $student->class_id)
                    ->where('exam_date', $generated->exam_date)
                    ->count()
                : null;

            $latestTerm = $grouped->keys()->first();

            foreach ($grouped as $termName => $rows) {
                $avg = round($rows->avg('score'), 1);
                $terms[$termName] = [
                    'average' => $avg,
                    'remarks' => $this->performanceLabel($avg),
                    'position' => ($generated && $termName === $latestTerm)
                        ? ($generated->rank . ($classSize ? '/' . $classSize : ''))
                        : '—',
                    'teacher_remarks' => $rows->pluck('remarks')->filter()->first() ?? 'No remarks yet.',
                    'results' => $rows->map(fn ($r) => [
                        'subject' => $r->availablesubject->name ?? $r->availablesubject->subject_name ?? 'Subject',
                        'score' => $r->score,
                        'grade' => $this->gradeLabel((int) $r->score),
                    ])->values()->all(),
                ];
            }

            $termKeys = array_keys($terms);
            $currentTerm = $termKeys[0] ?? null;
            $previousTerm = $termKeys[1] ?? null;
        }

        return view('StudentPanel.exams-results', compact('student', 'terms', 'currentTerm', 'previousTerm'));
    }

    public function showAttendanceCheckin()
    {
        $student = $this->studentContext->loggedInStudent();
        $today = null;
        $records = collect();
        if ($student) {
            $today = Attendance::where('student_id', $student->id)->whereDate('date', today())->first();
            $records = Attendance::where('student_id', $student->id)->orderByDesc('date')->limit(15)->get();
        }

        return view('StudentPanel.attendance.checkin', compact('student', 'today', 'records'));
    }

    public function showAttendanceReport()
    {
        $student = $this->studentContext->loggedInStudent();
        $records = collect();
        $stats = ['total' => 0, 'present' => 0, 'absent' => 0, 'pct' => 0];
        $monthly = collect();

        if ($student) {
            $records = Attendance::where('student_id', $student->id)->orderByDesc('date')->get();
            $total = $records->count();
            $present = $records->where('status', '1')->count();
            $absent = $records->where('status', '0')->count();

            $stats = [
                'total' => $total,
                'present' => $present,
                'absent' => $absent,
                'pct' => $total ? (int) round(($present / $total) * 100) : 0,
            ];

            $monthly = $records->groupBy(fn ($r) => \Carbon\Carbon::parse($r->date)->format('M Y'))
                ->map(fn ($rows) => $rows->count() ? (int) round($rows->where('status', '1')->count() / $rows->count() * 100) : 0)
                ->take(6);
        }

        return view('StudentPanel.attendance.attendancereport', compact('student', 'records', 'stats', 'monthly'));
    }

    private function gradeLabel(int $score): string
    {
        if ($score >= 90) return 'A+';
        if ($score >= 80) return 'A';
        if ($score >= 70) return 'B';
        if ($score >= 60) return 'C';
        return 'D';
    }

    private function performanceLabel(float $avg): string
    {
        if ($avg >= 90) return 'Excellent';
        if ($avg >= 80) return 'Very Good';
        if ($avg >= 70) return 'Good';
        if ($avg >= 60) return 'Fair';
        return 'Needs Improvement';
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
