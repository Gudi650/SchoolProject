<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class StudentAttendanceReport extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function ViewStudentAttendance(Request $request)
    {
        $data = $this->teacherContext->attendanceContext();

        if (!$this->teacherContext->isClassTeacher($data['teacher']) || !$data['classId']) {
            abort(403, 'Only the class teacher can view attendance records.');
        }

        $records = Attendance::where('school_id', $data['schoolId'])
            ->where('class-available_id', $data['classId'])
            ->with('student')
            ->latest('date')
            ->get();

        return view('TeacherPanel.studentattendance', [
            'records' => $records,
            'className' => $data['className'],
            'classId' => $data['classId'],
            'schoolId' => $data['schoolId'],
        ]);
    }

    public function export(Request $request)
    {
        $data = $this->teacherContext->attendanceContext();

        if (!$this->teacherContext->isClassTeacher($data['teacher']) || !$data['classId']) {
            abort(403);
        }

        $records = Attendance::where('school_id', $data['schoolId'])
            ->where('class-available_id', $data['classId'])
            ->with('student')
            ->orderByDesc('date')
            ->get();

        $csv = "date,student,status,note\n";
        foreach ($records as $row) {
            $name = trim(($row->student->fname ?? '') . ' ' . ($row->student->lname ?? ''));
            $status = $row->status == 1 ? 'present' : 'absent';
            $note = str_replace('"', '""', $row->note ?? '');
            $csv .= "{$row->date},\"{$name}\",{$status},\"{$note}\"\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="attendance.csv"',
        ]);
    }
}
