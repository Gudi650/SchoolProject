<?php

namespace App\Http\Controllers;

use App\Models\ClassAvailable;
use App\Services\ExamService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private ExamService $exams,
    ) {
    }

    public function index()
    {
        $teacher = $this->teacherContext->requireTeacher();

        return view('TeacherPanel.exams', [
            'exams' => $this->exams->forSchool($teacher),
            'classes' => $this->teacherContext->schoolClasses($teacher->school_id),
        ]);
    }

    public function store(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'term' => 'required|string|max:255',
            'exam_date' => 'required|date',
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'exists:class_availables,id',
        ]);

        abort_unless(
            ClassAvailable::selectable()
                ->where('school_id', $teacher->school_id)
                ->whereIn('id', $data['class_ids'])
                ->count() === count(array_unique($data['class_ids'])),
            403
        );

        $this->exams->create($teacher, $data);

        return redirect()->route('teacher.exams')->with('success', 'Exam created as draft.');
    }

    public function open(int $exam)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $record = $this->exams->findForSchool($teacher, $exam);
        $this->exams->setStatus($record, 'open');

        return back()->with('success', 'Exam opened for marking.');
    }

    public function publish(int $exam)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $record = $this->exams->findForSchool($teacher, $exam);

        if ($record->results()->doesntExist()) {
            return back()->with('error', 'Post marks before publishing.');
        }

        foreach ($record->classes as $class) {
            if ($this->exams->classResults($record, $class->id)->isNotEmpty()) {
                $this->exams->generate($record, $class->id);
            }
        }

        $this->exams->setStatus($record, 'published');

        return back()->with('success', 'Exam published. Students can now view results.');
    }

    public function unpublish(int $exam)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $record = $this->exams->findForSchool($teacher, $exam);
        $this->exams->setStatus($record, 'open');

        return back()->with('success', 'Exam unpublished. Marks can be edited again.');
    }
}
