<?php

namespace App\Http\Controllers;

use App\Models\AssignedRole;
use App\Models\ClassAvailable;
use App\Models\Subclass;
use App\Models\Teacher;
use App\Models\TeacherRole;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function manageClasses()
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $classes = ClassAvailable::where('school_id', $head->school_id)->orderBy('name')->get();

        return view('TeacherPanel.manageclasses', [
            'classes' => $classes->where('is_active', true),
            'archivedClasses' => $classes->where('is_active', false),
            'subclasses' => Subclass::where('school_id', $head->school_id)->withCount('students')->orderBy('subclass_name')->get(),
        ]);
    }

    public function storeClass(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('class_availables', 'name')->where(fn ($query) => $query->where('school_id', $head->school_id)),
            ],
        ]);

        ClassAvailable::create([
            'name' => $data['name'],
            'school_id' => $head->school_id,
        ]);

        return back()->with('success', 'Class added.');
    }

    public function storeSubclass(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'subclass_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subclasses', 'subclass_name')->where(fn ($query) => $query->where('school_id', $head->school_id)),
            ],
        ]);

        Subclass::create($data + ['school_id' => $head->school_id]);

        return back()->with('success', 'Subclass added.');
    }

    public function removeSubclass(int $subclassId)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $subclass = Subclass::where('id', $subclassId)->where('school_id', $head->school_id)->firstOrFail();

        if ($subclass->students()->exists()) {
            return back()->with('error', 'This subclass is assigned to students and cannot be removed.');
        }

        $subclass->delete();

        return back()->with('success', 'Subclass removed.');
    }

    public function archiveClass(int $classId)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $class = ClassAvailable::where('id', $classId)
            ->where('school_id', $head->school_id)
            ->where('is_active', true)
            ->firstOrFail();
        $class->update(['is_active' => false]);

        return back()->with('success', 'Class archived. Its records have been preserved.');
    }

    public function restoreClass(int $classId)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $class = ClassAvailable::where('id', $classId)
            ->where('school_id', $head->school_id)
            ->where('is_active', false)
            ->firstOrFail();
        $class->update(['is_active' => true]);

        return back()->with('success', 'Class restored.');
    }

    public function assignClasses(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'class-available_id' => ['required', 'exists:class_availables,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
        ]);

        abort_unless(ClassAvailable::active()->where('id', $data['class-available_id'])->where('school_id', $head->school_id)->exists(), 403);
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
