<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function registerStudentAttendance(Request $request)
    {
        $data = $this->requireClassTeacher();
        $date = $request->input('date', now()->toDateString());

        $existing = Attendance::where('class-available_id', $data['classId'])
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        return view('TeacherPanel.registerattendance', [
            'students' => $data['students'],
            'className' => $data['className'],
            'classId' => $data['classId'],
            'date' => $date,
            'existing' => $existing,
            'editing' => $existing->isNotEmpty(),
        ]);
    }

    public function saveAttendance(Request $request)
    {
        $data = $this->requireClassTeacher();

        $validated = $request->validate([
            'date' => 'required|date',
            'status' => 'required|array',
            'status.*' => 'required|in:1,0',
            'note' => 'nullable|array',
            'note.*' => 'nullable|string|max:255',
        ]);

        $studentIds = $data['students']->pluck('id');

        foreach ($studentIds as $studentId) {
            if (!array_key_exists($studentId, $validated['status'])) {
                continue;
            }

            Attendance::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'class-available_id' => $data['classId'],
                    'date' => $validated['date'],
                ],
                [
                    'school_id' => $data['schoolId'],
                    'teacher_id' => $data['teacher']->id,
                    'status' => $validated['status'][$studentId],
                    'note' => $validated['note'][$studentId] ?? null,
                ]
            );
        }

        return redirect()
            ->route('teacher.registerstudentattendance.view', ['date' => $validated['date']])
            ->with('success', 'Attendance saved for ' . $validated['date'] . '.');
    }

    private function requireClassTeacher(): array
    {
        $data = $this->teacherContext->attendanceContext();

        if (!$this->teacherContext->isClassTeacher($data['teacher']) || !$data['classId']) {
            abort(403, 'Only the class teacher can manage attendance.');
        }

        return $data;
    }
}
