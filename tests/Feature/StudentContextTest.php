<?php

namespace Tests\Feature;

use App\Models\ClassAvailable;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_switch_between_linked_children_only(): void
    {
        $parent = User::factory()->create();
        $otherParent = User::factory()->create();
        $school = School::factory()->create();
        $class = ClassAvailable::create(['name' => 'Class 1', 'school_id' => $school->id]);
        $firstChild = $this->createStudent($parent, $class->id);
        $secondChild = $this->createStudent($parent, $class->id);
        $otherChild = $this->createStudent($otherParent, $class->id);

        $this->actingAs($parent);
        $this->assertSame($firstChild->id, app(StudentContextService::class)->loggedInStudent()?->id);

        $this->actingAs($parent)
            ->post(route('student.context.switch'), ['student_id' => $secondChild->id])
            ->assertRedirect(route('student.homepage'))
            ->assertSessionHas('active_student_id', $secondChild->id);

        $this->assertSame($secondChild->id, app(StudentContextService::class)->loggedInStudent()?->id);

        $this->actingAs($parent)
            ->post(route('student.context.switch'), ['student_id' => $otherChild->id])
            ->assertNotFound();

        $this->assertSame($secondChild->id, app(StudentContextService::class)->loggedInStudent()?->id);
    }

    public function test_student_registration_adds_a_child_without_replacing_existing_child(): void
    {
        $parent = User::factory()->create();
        $school = School::factory()->create();
        $class = ClassAvailable::create(['name' => 'Class 1', 'school_id' => $school->id]);
        $this->createStudent($parent, $class->id);

        $this->actingAs($parent)
            ->withSession(['school_id' => $school->id])
            ->post(route('studentregistration'), [
                'fname' => 'New',
                'mname' => '',
                'lname' => 'Child',
                'date_of_birth' => '2015-01-01',
                'gender' => 'female',
                'class_id' => $class->id,
            ])
            ->assertRedirect(route('showparentregistration'));

        $this->assertSame(2, Student::where('user_id', $parent->id)->count());
        $this->assertSame(
            Student::where('user_id', $parent->id)->latest('id')->value('id'),
            session('active_student_id')
        );
    }

    private function createStudent(User $parent, int $classId): Student
    {
        return Student::create([
            'user_id' => $parent->id,
            'fname' => 'Child',
            'mname' => '',
            'lname' => 'Student',
            'date_of_birth' => '2015-01-01',
            'gender' => 'female',
            'class_id' => $classId,
        ]);
    }
}
