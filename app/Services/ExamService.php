<?php

namespace App\Services;

use App\Models\AssignedSubject;
use App\Models\Exam;
use App\Models\ExamResults;
use App\Models\GeneratedResults;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\availablesubject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamService
{
    public function forSchool(Teacher $teacher)
    {
        return Exam::with('classes')
            ->where('school_id', $teacher->school_id)
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();
    }

    public function findForSchool(Teacher $teacher, int $examId): Exam
    {
        return Exam::with('classes')
            ->where('school_id', $teacher->school_id)
            ->findOrFail($examId);
    }

    public function create(Teacher $teacher, array $data): Exam
    {
        return DB::transaction(function () use ($teacher, $data) {
            $exam = Exam::create([
                'school_id' => $teacher->school_id,
                'created_by' => $teacher->id,
                'name' => $data['name'],
                'term' => $data['term'],
                'exam_date' => $data['exam_date'],
                'status' => 'draft',
            ]);

            $exam->classes()->sync($data['class_ids']);

            return $exam;
        });
    }

    public function setStatus(Exam $exam, string $status): void
    {
        $exam->update(['status' => $status]);
    }

    public function assignedPairs(Teacher $teacher): Collection
    {
        return AssignedSubject::with(['classAvailable', 'availablesubject'])
            ->where('teacher_id', $teacher->id)
            ->where('school_id', $teacher->school_id)
            ->get();
    }

    public function canMark(Teacher $teacher, Exam $exam, int $classId, int $subjectId): bool
    {
        if ($exam->school_id !== $teacher->school_id) {
            return false;
        }

        if (!$exam->classes->contains('id', $classId)) {
            return false;
        }

        return AssignedSubject::where('teacher_id', $teacher->id)
            ->where('class_id', $classId)
            ->where('availablesubject_id', $subjectId)
            ->exists();
    }

    public function studentsForClass(Teacher $teacher, int $classId)
    {
        return Student::where('school_id', $teacher->school_id)
            ->where('class_id', $classId)
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();
    }

    public function resultsFor(Exam $exam, int $classId, int $subjectId)
    {
        return ExamResults::with('students')
            ->where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->get();
    }

    public function saveMarks(Teacher $teacher, Exam $exam, int $classId, int $subjectId, array $rows): void
    {
        foreach ($rows as $row) {
            ExamResults::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $row['student_id'],
                    'subject_id' => $subjectId,
                ],
                [
                    'class_id' => $classId,
                    'teacher_id' => $teacher->id,
                    'school_id' => $teacher->school_id,
                    'TermName' => $exam->label(),
                    'exam_date' => $exam->exam_date,
                    'score' => $row['score'],
                    'remarks' => $row['remarks'] ?? null,
                ]
            );
        }
    }

    public function updateMark(Exam $exam, int $resultId, int $score, ?string $remarks): void
    {
        ExamResults::where('id', $resultId)
            ->where('exam_id', $exam->id)
            ->update([
                'score' => $score,
                'remarks' => $remarks,
            ]);
    }

    public function classResults(Exam $exam, int $classId)
    {
        return ExamResults::where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->get();
    }

    public function missingSubjects(Exam $exam, int $classId): Collection
    {
        $assigned = AssignedSubject::with('availablesubject')
            ->where('school_id', $exam->school_id)
            ->where('class_id', $classId)
            ->get()
            ->unique('availablesubject_id');

        $posted = $this->classResults($exam, $classId)->pluck('subject_id')->unique();

        return $assigned->filter(fn ($row) => !$posted->contains($row->availablesubject_id))->values();
    }

    public function generate(Exam $exam, int $classId): void
    {
        $results = $this->classResults($exam, $classId);

        abort_if($results->isEmpty(), 422, 'No marks posted for this class yet.');

        $grouped = $results->groupBy('student_id')->map(function ($rows, $studentId) {
            return [
                'student_id' => (int) $studentId,
                'total' => (int) $rows->sum('score'),
                'average' => round($rows->avg('score'), 2),
            ];
        })->sortByDesc('average')->values();

        GeneratedResults::where('exam_id', $exam->id)->where('class_id', $classId)->delete();

        $rank = 0;
        $prevAvg = null;

        foreach ($grouped as $item) {
            if ($prevAvg !== $item['average']) {
                $rank++;
                $prevAvg = $item['average'];
            }

            GeneratedResults::create([
                'exam_id' => $exam->id,
                'school_id' => $exam->school_id,
                'class_id' => $classId,
                'exam_date' => $exam->exam_date,
                'student_id' => $item['student_id'],
                'total_score' => $item['total'],
                'average_score' => $item['average'],
                'rank' => $rank,
            ]);
        }
    }

    public function rankedSummaries(Exam $exam, int $classId): array
    {
        $saved = GeneratedResults::where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->get()
            ->keyBy('student_id');

        if ($saved->isNotEmpty()) {
            return $saved->map(fn ($row) => [
                'average_score' => $row->average_score,
                'total_score' => $row->total_score,
                'rank' => $row->rank,
            ])->all();
        }

        $results = $this->classResults($exam, $classId);
        $summaries = [];

        foreach ($results->groupBy('student_id') as $studentId => $rows) {
            $summaries[$studentId] = [
                'average_score' => $rows->avg('score'),
                'total_score' => $rows->sum('score'),
            ];
        }

        $rank = 1;
        foreach (collect($summaries)->sortByDesc('average_score') as $studentId => $summary) {
            $summaries[$studentId] = $summary + ['rank' => $rank++];
        }

        return $summaries;
    }

    public function analysis(Teacher $teacher, ?int $classId, ?int $subjectId, ?int $examId): array
    {
        $exams = Exam::where('school_id', $teacher->school_id)
            ->whereIn('status', ['open', 'published'])
            ->orderBy('exam_date')
            ->get();

        $current = $examId ? $exams->firstWhere('id', $examId) : $exams->last();
        $previous = $current
            ? $exams->where('exam_date', '<', $current->exam_date)->sortByDesc('exam_date')->first()
                ?? $exams->where('id', '<', $current->id)->sortByDesc('id')->first()
            : null;

        $comparison = [];
        if ($current && $classId && $subjectId) {
            $students = $this->studentsForClass($teacher, $classId);
            $currentRows = ExamResults::where('exam_id', $current->id)->where('class_id', $classId)->where('subject_id', $subjectId)->get()->keyBy('student_id');
            $previousRows = $previous
                ? ExamResults::where('exam_id', $previous->id)->where('class_id', $classId)->where('subject_id', $subjectId)->get()->keyBy('student_id')
                : collect();

            foreach ($students as $student) {
                $comparison[] = [
                    'name' => trim($student->fname . ' ' . $student->lname),
                    'current' => $currentRows[$student->id]->score ?? null,
                    'previous' => $previousRows[$student->id]->score ?? null,
                ];
            }
        }

        $seriesExams = $exams->take(-6)->values();
        $subjects = availablesubject::where('school_id', $teacher->school_id)->get();
        $series = ['exams' => $seriesExams->pluck('name')->all(), 'subjects' => []];

        if ($classId) {
            foreach ($subjects as $subject) {
                $series['subjects'][$subject->subject_name] = $seriesExams->map(function ($exam) use ($classId, $subject) {
                    $avg = ExamResults::where('exam_id', $exam->id)
                        ->where('class_id', $classId)
                        ->where('subject_id', $subject->id)
                        ->avg('score');

                    return $avg !== null ? round($avg, 1) : null;
                })->all();
            }
        }

        return compact('exams', 'current', 'previous', 'comparison', 'series', 'subjects');
    }

    public function publishedForStudent(Student $student): array
    {
        $exams = Exam::with('classes')
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->whereHas('classes', fn ($q) => $q->where('class_availables.id', $student->class_id))
            ->orderByDesc('exam_date')
            ->get();

        $terms = [];

        foreach ($exams as $exam) {
            $rows = ExamResults::with('availablesubject')
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->get();

            if ($rows->isEmpty()) {
                continue;
            }

            $generated = GeneratedResults::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->first();

            $classSize = GeneratedResults::where('exam_id', $exam->id)
                ->where('class_id', $student->class_id)
                ->count();

            $avg = round($rows->avg('score'), 1);
            $terms[$exam->label()] = [
                'average' => $avg,
                'remarks' => $this->performanceLabel($avg),
                'position' => $generated ? ($generated->rank . ($classSize ? '/' . $classSize : '')) : '—',
                'teacher_remarks' => $rows->pluck('remarks')->filter()->first() ?? 'No remarks yet.',
                'results' => $rows->map(fn ($r) => [
                    'subject' => $r->availablesubject->subject_name ?? 'Subject',
                    'score' => $r->score,
                    'grade' => $this->gradeLabel((int) $r->score),
                ])->values()->all(),
            ];
        }

        $keys = array_keys($terms);

        return [
            'terms' => $terms,
            'currentTerm' => $keys[0] ?? null,
            'previousTerm' => $keys[1] ?? null,
        ];
    }

    public function gradeLabel(int $score): string
    {
        if ($score >= 85) return 'A';
        if ($score >= 70) return 'B';
        if ($score >= 55) return 'C';
        if ($score >= 40) return 'D';
        return 'F';
    }

    public function performanceLabel(float $avg): string
    {
        if ($avg >= 90) return 'Excellent';
        if ($avg >= 80) return 'Very Good';
        if ($avg >= 70) return 'Good';
        if ($avg >= 60) return 'Fair';
        return 'Needs Improvement';
    }

    public function subjectName($subject): string
    {
        return $subject->subject_name ?? $subject->name ?? 'Subject';
    }
}
