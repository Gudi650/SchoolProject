<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class StudentContextService
{
    public function students(): Collection
    {
        $user = Auth::user();

        return $user
            ? $user->students()->orderBy('fname')->orderBy('lname')->get()
            : collect();
    }

    public function loggedInStudent(): ?Student
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $students = $user->students();
        $activeStudentId = session('active_student_id');
        $student = $activeStudentId ? $students->find($activeStudentId) : null;

        if (!$student) {
            $student = $students->orderBy('id')->first();
            if ($student) {
                session(['active_student_id' => $student->id]);
            }
        }

        return $student;
    }

    public function schoolId(?Student $student = null): ?int
    {
        return ($student ?? $this->loggedInStudent())?->school_id;
    }

    public function classId(?Student $student = null): ?int
    {
        return ($student ?? $this->loggedInStudent())?->class_id;
    }

    public function requireStudent(): Student
    {
        $student = $this->loggedInStudent();
        abort_if(!$student, 403);

        return $student;
    }

    public function authorizeStudent(int $studentId): void
    {
        abort_if($this->loggedInStudent()?->id !== $studentId, 403);
    }
}
