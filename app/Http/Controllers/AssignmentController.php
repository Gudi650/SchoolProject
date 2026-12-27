<?php

namespace App\Http\Controllers;

use App\Models\AssignedSubject;
use App\Models\Assignment;
use App\Services\StudentContextService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private StudentContextService $studentContext,
    ) {
    }

    public function showTeacherAssignments(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $assigned = $this->assignedPairs($teacher);
        $editing = $request->integer('edit')
            ? $this->owned($teacher->id, $request->integer('edit'))
            : null;

        $assignments = Assignment::with(['classAvailable', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        return view('TeacherPanel.assignments.assignments', compact('teacher', 'assigned', 'assignments', 'editing'));
    }

    public function storeTeacherAssignment(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $data = $this->validated($request, $teacher);
        $pair = $this->pairFor($teacher, $data['assigned_id']);

        Assignment::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'due_date' => $data['due_date'],
            'school_id' => $teacher->school_id,
            'teacher_id' => $teacher->id,
            'class-available_id' => $pair->class_id,
            'subject_id' => $pair->availablesubject_id,
            'attachment' => $request->hasFile('attachment')
                ? $request->file('attachment')->store('assignments', 'public')
                : null,
            'status' => $data['action'] === 'publish' ? 'published' : 'draft',
        ]);

        return redirect()->route('teacher.assignments')->with('success', $data['action'] === 'publish' ? 'Assignment published.' : 'Draft saved.');
    }

    public function updateTeacherAssignment(Request $request, int $assignment)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $record = $this->owned($teacher->id, $assignment);
        $data = $this->validated($request, $teacher);
        $pair = $this->pairFor($teacher, $data['assigned_id']);

        $path = $record->attachment;
        if ($request->hasFile('attachment')) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('attachment')->store('assignments', 'public');
        }

        $record->update([
            'title' => $data['title'],
            'description' => $data['description'],
            'due_date' => $data['due_date'],
            'class-available_id' => $pair->class_id,
            'subject_id' => $pair->availablesubject_id,
            'attachment' => $path,
            'status' => $data['action'] === 'publish' ? 'published' : $record->status,
        ]);

        return redirect()->route('teacher.assignments')->with('success', 'Assignment updated.');
    }

    public function publishTeacherAssignment(int $assignment)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $this->owned($teacher->id, $assignment)->update(['status' => 'published']);

        return back()->with('success', 'Assignment published.');
    }

    public function closeTeacherAssignment(int $assignment)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $this->owned($teacher->id, $assignment)->update(['status' => 'closed']);

        return back()->with('success', 'Assignment closed.');
    }

    public function destroyTeacherAssignment(int $assignment)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $record = $this->owned($teacher->id, $assignment);

        if ($record->attachment) {
            Storage::disk('public')->delete($record->attachment);
        }

        $record->delete();

        return redirect()->route('teacher.assignments')->with('success', 'Assignment deleted.');
    }

    public function showStudentAssignments()
    {
        $student = $this->studentContext->requireStudent();

        $assignments = Assignment::with(['teacher', 'classAvailable', 'subject'])
            ->where('school_id', $student->school_id)
            ->where('class-available_id', $student->class_id)
            ->whereIn('status', ['published', 'closed'])
            ->latest()
            ->get();

        return view('StudentPanel.assignment', compact('student', 'assignments'));
    }

    private function assignedPairs($teacher)
    {
        return AssignedSubject::with(['classAvailable', 'availablesubject'])
            ->where('teacher_id', $teacher->id)
            ->get();
    }

    private function pairFor($teacher, int $assignedId): AssignedSubject
    {
        $pair = AssignedSubject::where('id', $assignedId)->where('teacher_id', $teacher->id)->first();
        abort_if(!$pair, 403);

        return $pair;
    }

    private function owned(int $teacherId, int $id): Assignment
    {
        return Assignment::where('id', $id)->where('teacher_id', $teacherId)->firstOrFail();
    }

    private function validated(Request $request, $teacher): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'due_date' => ['required', 'date'],
            'assigned_id' => ['required', 'integer'],
            'action' => ['required', 'in:draft,publish,save'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,zip,png,jpg,jpeg'],
        ]);
    }
}
