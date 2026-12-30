<?php

namespace App\Http\Controllers;

use App\Models\AssignedRole;
use App\Models\Teacher;
use App\Models\TeacherRole;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class TeacherRoleController extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function showAssignRoles()
    {
        $head = $this->teacherContext->requireHeadTeacher();

        return view('TeacherPanel.assignroles', [
            'teachers' => Teacher::where('school_id', $head->school_id)->with('assignedroles.teacherRole')->orderBy('fname')->get(),
            'teacherroles' => TeacherRole::orderBy('name')->get(),
        ]);
    }

    public function assignTeacherRoles(Request $request)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $data = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'teacher_role_id' => ['required', 'exists:teacher_roles,id'],
        ]);

        $teacher = Teacher::where('id', $data['teacher_id'])->where('school_id', $head->school_id)->first();
        abort_if(!$teacher, 403);

        AssignedRole::firstOrCreate([
            'teacher_id' => $teacher->id,
            'teacher_role_id' => $data['teacher_role_id'],
        ]);

        return back()->with('success', 'Role assigned.');
    }

    public function removeTeacherRole(int $id)
    {
        $head = $this->teacherContext->requireHeadTeacher();
        $assigned = AssignedRole::with(['teacherRole', 'teacher'])->find($id);
        abort_if(!$assigned || $assigned->teacher?->school_id !== $head->school_id, 403);

        if ($assigned->teacherRole?->name === 'Head Teacher') {
            $heads = AssignedRole::where('teacher_role_id', $assigned->teacher_role_id)
                ->whereHas('teacher', fn ($q) => $q->where('school_id', $head->school_id))
                ->count();
            if ($heads <= 1) {
                return back()->with('error', 'Keep at least one Head Teacher.');
            }
        }

        $assigned->delete();

        return back()->with('success', 'Role removed.');
    }
}
