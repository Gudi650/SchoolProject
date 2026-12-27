<?php

namespace App\Http\Controllers;

use App\Services\ExamService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class ExamAnalysisController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private ExamService $exams,
    ) {
    }

    public function index(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $classId = $request->integer('class_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $examId = $request->integer('exam_id') ?: null;

        $payload = $this->exams->analysis($teacher, $classId, $subjectId, $examId);

        return view('TeacherPanel.examanalysis', [
            'classes' => $this->teacherContext->schoolClasses($teacher->school_id),
            'subjects' => $this->teacherContext->subjects($teacher),
            'exams' => $payload['exams'],
            'current' => $payload['current'],
            'previous' => $payload['previous'],
            'comparison' => $payload['comparison'],
            'series' => $payload['series'],
            'classId' => $classId,
            'subjectId' => $subjectId,
            'examId' => $examId ?: $payload['current']?->id,
        ]);
    }
}
