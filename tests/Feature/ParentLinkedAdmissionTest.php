<?php

namespace Tests\Feature;

use App\Models\ClassAvailable;
use App\Models\ParentData;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\parentEnrolllment;
use App\Models\studentEnrollDetails;
use App\Models\studentEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentLinkedAdmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admissions_share_parent_login_and_link_existing_siblings(): void
    {
        [$teacherUser, $school, $class] = $this->teacherAndClass();
        $parent = $this->parentEnrollment();
        $legacyUser = User::factory()->create(['roles' => 'student']);
        $legacyStudent = $this->createStudent($legacyUser, $school, $class, 'Older');
        ParentData::create([
            'student_id' => $legacyStudent->id,
            'fname' => $parent->fname,
            'lname' => $parent->lname,
            'email' => $parent->email,
            'phone' => $parent->phone,
            'rtnship' => 'mother',
            'city' => 'Town',
        ]);

        $firstApplicant = $this->createApplicant($parent, $school, 'First');
        $this->actingAs($teacherUser)
            ->post(route('teacher.studentenrollment.admitapplicant', $firstApplicant->id), ['class_id' => $class->id])
            ->assertSessionHas('success');

        $parentAccount = User::where('email', $parent->email)->firstOrFail();
        $this->assertSame('parent', $parentAccount->roles);
        $this->assertDatabaseHas('students', ['id' => $legacyStudent->id, 'user_id' => $parentAccount->id]);
        $this->assertDatabaseHas('students', ['id' => $firstApplicant->fresh()->student_id, 'user_id' => $parentAccount->id]);

        $secondApplicant = $this->createApplicant($parent, $school, 'Second');
        $this->actingAs($teacherUser)
            ->post(route('teacher.studentenrollment.admitapplicant', $secondApplicant->id), ['class_id' => $class->id])
            ->assertSessionHas('success');

        $this->assertSame(3, $parentAccount->students()->count());
        $this->assertSame(1, User::where('email', $parent->email)->count());
    }

    public function test_admission_does_not_reuse_non_parent_account_for_parent_email(): void
    {
        [$teacherUser, $school, $class] = $this->teacherAndClass();
        $parent = $this->parentEnrollment();
        User::factory()->create(['email' => $parent->email, 'roles' => 'teacher']);
        $applicant = $this->createApplicant($parent, $school, 'New');

        $this->actingAs($teacherUser)
            ->post(route('teacher.studentenrollment.admitapplicant', $applicant->id), ['class_id' => $class->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Student::count());
        $this->assertSame('passed', $applicant->fresh()->status);
    }

    private function teacherAndClass(): array
    {
        $school = School::factory()->create();
        $teacherUser = User::factory()->create();
        Teacher::create([
            'fname' => 'Teacher',
            'lname' => 'Account',
            'email' => 'teacher@example.test',
            'gender' => 'female',
            'school_id' => $school->id,
            'user_id' => $teacherUser->id,
        ]);
        $class = ClassAvailable::create(['name' => 'Class 1', 'school_id' => $school->id]);

        return [$teacherUser, $school, $class];
    }

    private function parentEnrollment(): parentEnrolllment
    {
        return parentEnrolllment::create([
            'fname' => 'Parent',
            'mname' => '',
            'lname' => 'Account',
            'gender' => 'female',
            'relationship' => 'mother',
            'phone' => '+255700000000',
            'email' => 'parent@example.test',
            'city' => 'Town',
        ]);
    }

    private function createApplicant(parentEnrolllment $parent, School $school, string $name): studentEnrollDetails
    {
        $enrollment = studentEnrollment::create([
            'student_enrollment_id' => random_int(100000, 999999),
            'fname' => $name,
            'mname' => '',
            'lname' => 'Child',
            'gender' => 'female',
            'date_of_birth' => '2015-01-01',
            'email' => strtolower($name).'@example.test',
            'school_id' => $school->id,
            'parent_enrollment_id' => $parent->id,
        ]);

        return studentEnrollDetails::create([
            'student_enrollment_id' => $enrollment->student_enrollment_id,
            'grade_applied_for' => 'Class 1',
            'status' => 'passed',
        ]);
    }

    private function createStudent(User $user, School $school, ClassAvailable $class, string $name): Student
    {
        return Student::create([
            'user_id' => $user->id,
            'fname' => $name,
            'mname' => '',
            'lname' => 'Child',
            'date_of_birth' => '2015-01-01',
            'gender' => 'female',
            'class_id' => $class->id,
            'school_id' => $school->id,
        ]);
    }
}
