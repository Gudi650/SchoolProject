<?php

namespace App\Http\Controllers;

use App\Services\ExamService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class PostExamResults extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private ExamService $exams,
    ) {
    }

    public function showPostExamPage(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $assigned = $this->exams->assignedPairs($teacher);
        $openExams = $this->exams->forSchool($teacher)->whereIn('status', ['open', 'published']);

        $exam = $request->filled('exam_id') ? $this->exams->findForSchool($teacher, (int) $request->exam_id) : null;
        $classId = $request->integer('class_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;

        $students = collect();
        $studentresults = collect();
        $canMark = false;

        if ($exam && $classId && $subjectId) {
            $canMark = $this->exams->canMark($teacher, $exam, $classId, $subjectId);
            abort_unless($canMark, 403);

            $students = $this->exams->studentsForClass($teacher, $classId);
            $studentresults = $this->exams->resultsFor($exam, $classId, $subjectId);
        }

        return view('TeacherPanel.postresults', [
            'assigned' => $assigned,
            'openExams' => $openExams,
            'exam' => $exam,
            'classId' => $classId,
            'subjectId' => $subjectId,
            'students' => $students,
            'studentresults' => $studentresults,
            'canMark' => $canMark,
            'lowestScore' => $studentresults->min('score'),
            'highestScore' => $studentresults->max('score'),
            'averagescore' => $studentresults->avg('score'),
            'locked' => $exam?->isPublished() ?? false,
        ]);
    }

    public function postExamResults(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();

        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:class_availables,id',
            'subject_id' => 'required|exists:availablesubjects,id',
            'student_id' => 'required|array',
            'student_id.*' => 'exists:students,id',
            'score' => 'required|array',
            'score.*' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|array',
            'remarks.*' => 'nullable|string|max:255',
        ]);

        $exam = $this->exams->findForSchool($teacher, (int) $data['exam_id']);
        abort_unless($exam->isOpen(), 403, 'This exam is not open for marking.');
        abort_unless($this->exams->canMark($teacher, $exam, (int) $data['class_id'], (int) $data['subject_id']), 403);

        $rows = [];
        foreach ($data['student_id'] as $i => $studentId) {
            $rows[] = [
                'student_id' => $studentId,
                'score' => $data['score'][$i],
                'remarks' => $data['remarks'][$i] ?? null,
            ];
        }

        $this->exams->saveMarks($teacher, $exam, (int) $data['class_id'], (int) $data['subject_id'], $rows);

        return redirect()->route('teacher.postresults', [
            'exam_id' => $exam->id,
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
        ])->with('success', 'Results saved.');
    }

    public function updateExamResult(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();

        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:class_availables,id',
            'subject_id' => 'required|exists:availablesubjects,id',
            'result_id' => 'required|exists:exam_results,id',
            'score' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string|max:255',
        ]);

        $exam = $this->exams->findForSchool($teacher, (int) $data['exam_id']);
        abort_unless($exam->isOpen(), 403, 'Published exams are locked.');
        abort_unless($this->exams->canMark($teacher, $exam, (int) $data['class_id'], (int) $data['subject_id']), 403);

        $this->exams->updateMark($exam, (int) $data['result_id'], (int) $data['score'], $data['remarks'] ?? null);

        return redirect()->route('teacher.postresults', [
            'exam_id' => $exam->id,
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
        ])->with('success', 'Exam result updated.');
    }
}
