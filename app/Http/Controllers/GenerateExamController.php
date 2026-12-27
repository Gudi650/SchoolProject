<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\availablesubject;
use App\Services\ExamService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class GenerateExamController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private ExamService $exams,
    ) {
    }

    public function generateExamPage(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $exams = $this->exams->forSchool($teacher)->whereIn('status', ['open', 'published']);
        $exam = $request->filled('exam_id') ? $this->exams->findForSchool($teacher, (int) $request->exam_id) : null;
        $classId = $request->integer('class_id') ?: null;

        $subjects = collect();
        $examResults = collect();
        $students = collect();
        $rankedSummaries = [];
        $missing = collect();
        $saved = false;

        if ($exam && $classId) {
            abort_unless($exam->classes->contains('id', $classId), 403);
            $examResults = $this->exams->classResults($exam, $classId);
            $missing = $this->exams->missingSubjects($exam, $classId);

            if ($examResults->isNotEmpty()) {
                $subjects = availablesubject::whereIn('id', $examResults->pluck('subject_id')->unique())->get();
                $students = Student::whereIn('id', $examResults->pluck('student_id')->unique())->get();
                $rankedSummaries = $this->exams->rankedSummaries($exam, $classId);
                $students = $students->sortByDesc(fn ($s) => $rankedSummaries[$s->id]['average_score'] ?? 0)->values();
                $saved = $exam->generatedResults()->where('class_id', $classId)->exists();
            }
        }

        return view('TeacherPanel.generateresults', [
            'exams' => $exams,
            'exam' => $exam,
            'classId' => $classId,
            'classes' => $exam?->classes ?? collect(),
            'subjects' => $subjects,
            'examResults' => $examResults,
            'students' => $students,
            'resultSummaries' => $rankedSummaries,
            'missing' => $missing,
            'saved' => $saved,
        ]);
    }

    public function saveGeneratedResults(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:class_availables,id',
        ]);

        $exam = $this->exams->findForSchool($teacher, (int) $data['exam_id']);
        abort_if($exam->isPublished(), 403, 'Unpublish the exam before regenerating.');

        if ($this->exams->classResults($exam, (int) $data['class_id'])->isEmpty()) {
            return back()->withErrors('No marks posted for this class yet.');
        }

        $this->exams->generate($exam, (int) $data['class_id']);

        return redirect()->route('teacher.generateresults', $data)->with('success', 'Generated results saved.');
    }
}
