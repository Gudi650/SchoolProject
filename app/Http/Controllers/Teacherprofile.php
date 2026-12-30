<?php

namespace App\Http\Controllers;

use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class Teacherprofile extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function showProfile()
    {
        $teacher = $this->teacherContext->loggedInTeacher();

        return view('TeacherPanel.profile', [
            'teacher' => $teacher,
            'user' => auth()->user(),
            'assignedSubjects' => $this->teacherContext->assignedSubjectsFor($teacher),
            'classTeacherClass' => $this->teacherContext->classTeacherClass($teacher)['className'] ?? null,
            'roles' => $teacher?->assignedroles()->with('teacherRole')->get() ?? collect(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'email|max:255',
            'phone' => 'string|max:15',
        ]);

        $teacher = $this->teacherContext->loggedInTeacher();

        if ($teacher) {
            $updateData = array_filter([
                'email' => $validatedData['email'] ?? null,
                'phone' => $validatedData['phone'] ?? null,
            ], fn ($v) => $v !== null);

            if ($updateData) {
                $teacher->update($updateData);
            }
        }

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }
}
