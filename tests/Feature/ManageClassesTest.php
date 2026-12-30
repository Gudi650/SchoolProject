<?php

namespace Tests\Feature;

use App\Models\AssignedRole;
use App\Models\ClassAvailable;
use App\Models\School;
use App\Models\Student;
use App\Models\Subclass;
use App\Models\Teacher;
use App\Models\TeacherRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageClassesTest extends TestCase
{
    use RefreshDatabase;

    public function test_head_teacher_can_create_archive_and_restore_a_class(): void
    {
        [$user, $school] = $this->headTeacher();

        $this->actingAs($user)
            ->post(route('teacher.manageclasses.store'), ['name' => 'Form 2'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $class = ClassAvailable::where('school_id', $school->id)->where('name', 'Form 2')->firstOrFail();
        $this->assertTrue($class->is_active);

        $this->actingAs($user)
            ->patch(route('teacher.manageclasses.archive', $class->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('class_availables', ['id' => $class->id, 'is_active' => false]);
        $this->assertFalse(ClassAvailable::active()->whereKey($class->id)->exists());

        $this->actingAs($user)
            ->patch(route('teacher.manageclasses.restore', $class->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('class_availables', ['id' => $class->id, 'is_active' => true]);
    }

    public function test_non_head_teacher_cannot_manage_classes(): void
    {
        $school = School::factory()->create();
        $user = User::factory()->create();
        Teacher::create([
            'fname' => 'Regular',
            'lname' => 'Teacher',
            'email' => 'regular-teacher@example.com',
            'gender' => 'female',
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('teacher.manageclasses'))
            ->assertForbidden();
    }

    public function test_head_teacher_can_create_subclasses_and_cannot_remove_one_assigned_to_students(): void
    {
        [$user, $school] = $this->headTeacher();

        $this->actingAs($user)
            ->post(route('teacher.managesubclasses.store'), ['subclass_name' => 'A'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $subclass = Subclass::where('school_id', $school->id)->where('subclass_name', 'A')->firstOrFail();
        $class = ClassAvailable::create(['name' => 'Class 1', 'school_id' => $school->id]);
        $studentUser = User::factory()->create();
        $student = Student::create([
            'user_id' => $studentUser->id,
            'fname' => 'Test',
            'mname' => '',
            'lname' => 'Student',
            'date_of_birth' => '2015-01-01',
            'gender' => 'female',
            'class_id' => $class->id,
            'subclass_id' => $subclass->id,
            'school_id' => $school->id,
        ]);

        $this->assertSame('Class 1-A', $student->classDisplayName);

        $this->actingAs($user)
            ->delete(route('teacher.managesubclasses.remove', $subclass->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('subclasses', ['id' => $subclass->id]);
    }

    private function headTeacher(): array
    {
        $school = School::factory()->create();
        $user = User::factory()->create();
        $teacher = Teacher::create([
            'fname' => 'Head',
            'lname' => 'Teacher',
            'email' => 'head-teacher@example.com',
            'gender' => 'female',
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]);
        $role = TeacherRole::create(['name' => 'Head Teacher']);

        AssignedRole::create([
            'teacher_id' => $teacher->id,
            'teacher_role_id' => $role->id,
        ]);

        return [$user, $school];
    }
}
