<?php

namespace App\Http\Controllers;

use App\Models\AssignedSubject;
use App\Models\ClassAvailable;
use App\Models\Teacher;
use App\Models\availablesubject;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class AssignedSubjectController extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function showAssignedSubjects()
    {
        $teacher = $this->teacherContext->requireHeadTeacher();
        $schoolId = $teacher->school_id;

        return view('TeacherPanel.assignsubjects', [
            'teachers' => $this->teacherContext->schoolTeachers($schoolId),
            'subjects' => $this->teacherContext->subjects($teacher),
            'classes' => $this->teacherContext->schoolClasses($schoolId),
            'assignedTeachers' => AssignedSubject::where('school_id', $schoolId)
                ->with(['teacher', 'availablesubject', 'classAvailable'])
                ->get(),
        ]);
    }

    public function assignSubjectToTeacher(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'class_id' => ['required', 'exists:class_availables,id'],
            'availablesubject_id' => ['required', 'exists:availablesubjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
        ]);

        abort_unless(Teacher::where('id', $data['teacher_id'])->where('school_id', $head->school_id)->exists(), 403);
        abort_unless(ClassAvailable::selectable()->where('id', $data['class_id'])->where('school_id', $head->school_id)->exists(), 403);
        abort_unless(availablesubject::where('id', $data['availablesubject_id'])->where('school_id', $head->school_id)->exists(), 403);

        $exists = AssignedSubject::where('school_id', $head->school_id)
            ->where('teacher_id', $data['teacher_id'])
            ->where('class_id', $data['class_id'])
            ->where('availablesubject_id', $data['availablesubject_id'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'That class and subject are already assigned to this teacher.');
        }

        AssignedSubject::create($data + ['school_id' => $head->school_id]);

        return back()->with('success', 'Subject assigned.');
    }

    public function removeAssignedSubject(int $id)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $assigned = AssignedSubject::where('id', $id)->where('school_id', $head->school_id)->first();
        abort_if(!$assigned, 403);
        $assigned->delete();

        return back()->with('success', 'Subject assignment removed.');
    }
}
