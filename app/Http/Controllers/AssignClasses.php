<?php

namespace App\Http\Controllers;

use App\Models\AssignedRole;
use App\Models\ClassAvailable;
use App\Models\Teacher;
use App\Models\TeacherRole;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class AssignClasses extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function showAssignClasses()
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $roleId = TeacherRole::where('name', 'Class Teacher')->value('id');
        $schoolTeacherIds = Teacher::where('school_id', $head->school_id)->pluck('id');

        $classTeachers = AssignedRole::with(['teacher', 'classAvailable'])
            ->where('teacher_role_id', $roleId)
            ->whereIn('teacher_id', $schoolTeacherIds)
            ->get();

        return view('TeacherPanel.assignclasses', [
            'classes' => $this->teacherContext->schoolClasses($head->school_id),
            'classTeachers' => $classTeachers->unique('teacher_id')->values(),
            'assignedByClass' => $classTeachers->whereNotNull('class-available_id')->unique('class-available_id')->keyBy('class-available_id'),
        ]);
    }

    public function assignClasses(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'class-available_id' => ['required', 'exists:class_availables,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
        ]);

        abort_unless(ClassAvailable::where('id', $data['class-available_id'])->where('school_id', $head->school_id)->exists(), 403);
        abort_unless(Teacher::where('id', $data['teacher_id'])->where('school_id', $head->school_id)->exists(), 403);

        $roleId = TeacherRole::where('name', 'Class Teacher')->value('id');
        $assignment = AssignedRole::where('teacher_id', $data['teacher_id'])->where('teacher_role_id', $roleId)->first();

        if (!$assignment) {
            return back()->with('error', 'Give this teacher the Class Teacher role first.');
        }

        AssignedRole::where('teacher_role_id', $roleId)
            ->where('class-available_id', $data['class-available_id'])
            ->update(['class-available_id' => null]);

        $assignment->update(['class-available_id' => $data['class-available_id']]);

        return back()->with('success', 'Class teacher assigned.');
    }

    public function unassignClass(int $classId)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        abort_unless(ClassAvailable::where('id', $classId)->where('school_id', $head->school_id)->exists(), 403);

        $roleId = TeacherRole::where('name', 'Class Teacher')->value('id');
        AssignedRole::where('teacher_role_id', $roleId)->where('class-available_id', $classId)->update(['class-available_id' => null]);

        return back()->with('success', 'Class teacher unassigned.');
    }
}
