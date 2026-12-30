<?php

namespace Tests\Feature;

use App\Models\AssignedRole;
use App\Models\ClassAvailable;
use App\Models\School;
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
