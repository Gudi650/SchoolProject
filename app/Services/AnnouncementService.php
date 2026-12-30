<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AnnouncementService
{
    public const AUDIENCE_ALL = 0;
    public const AUDIENCE_ALL_STUDENTS = 2;
    public const AUDIENCE_ALL_TEACHERS = 3;
    public const AUDIENCE_BY_SUBJECT = 4;
    public const AUDIENCE_BY_CLASS = 5;

    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function audienceFromType(string $type): int
    {
        return match ($type) {
            'all' => self::AUDIENCE_ALL,
            'all_students' => self::AUDIENCE_ALL_STUDENTS,
            'all_teachers' => self::AUDIENCE_ALL_TEACHERS,
            'by_subject' => self::AUDIENCE_BY_SUBJECT,
            'by_class' => self::AUDIENCE_BY_CLASS,
            default => self::AUDIENCE_ALL_STUDENTS,
        };
    }

    public function typeFromAudience(int $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_ALL => 'all',
            self::AUDIENCE_ALL_STUDENTS => 'all_students',
            self::AUDIENCE_ALL_TEACHERS => 'all_teachers',
            self::AUDIENCE_BY_SUBJECT => 'by_subject',
            self::AUDIENCE_BY_CLASS => 'by_class',
            default => 'all_students',
        };
    }

    public function composeContext(Teacher $teacher): array
    {
        $class = $this->teacherContext->classTeacherAssignment($teacher)?->classAvailable;
        $subjects = $this->teacherContext->assignedSubjectsFor($teacher);

        return [
            'isHeadTeacher' => $this->teacherContext->isHeadTeacher($teacher),
            'classTeacherClass' => $class,
            'assignedSubjects' => $subjects,
            'canPost' => $this->teacherContext->isHeadTeacher($teacher) || $class || $subjects->isNotEmpty(),
        ];
    }

    public function label(Announcement $announcement): string
    {
        return match ((int) $announcement->intended_audience) {
            self::AUDIENCE_ALL => 'Everyone',
            self::AUDIENCE_ALL_STUDENTS => 'Students',
            self::AUDIENCE_ALL_TEACHERS => 'Staff',
            self::AUDIENCE_BY_SUBJECT => trim(($announcement->subject->subject_name ?? 'Subject') . ' · ' . ($announcement->classAvailable->name ?? 'Class')),
            self::AUDIENCE_BY_CLASS => $announcement->classAvailable->name ?? 'Class',
            default => 'General',
        };
    }

    public function forTeacher(Teacher $teacher, int $perPage = 10)
    {
        return $this->teacherFeedQuery($teacher)
            ->with(['classAvailable', 'subject'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function forStudent(Student $student, int $perPage = 10)
    {
        return Announcement::with(['classAvailable', 'subject'])
            ->where('school_id', $student->school_id)
            ->where(function ($query) use ($student) {
                $query->whereIn('intended_audience', [self::AUDIENCE_ALL, self::AUDIENCE_ALL_STUDENTS])
                    ->orWhere(function ($classQuery) use ($student) {
                        $classQuery->where('intended_audience', self::AUDIENCE_BY_CLASS)
                            ->where('class_available_id', $student->class_id);
                    })
                    ->orWhere(function ($subjectQuery) use ($student) {
                        $subjectQuery->where('intended_audience', self::AUDIENCE_BY_SUBJECT)
                            ->where('class_available_id', $student->class_id);
                    });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function forStaff(int $schoolId, int $perPage = 10)
    {
        return Announcement::with(['classAvailable', 'subject'])
            ->where('school_id', $schoolId)
            ->whereIn('intended_audience', [self::AUDIENCE_ALL, self::AUDIENCE_ALL_TEACHERS])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function recentForTeacher(Teacher $teacher, int $limit = 3)
    {
        return $this->teacherFeedQuery($teacher)->latest()->limit($limit)->get();
    }

    public function countForTeacher(Teacher $teacher): int
    {
        return $this->teacherFeedQuery($teacher)->count();
    }

    public function canEdit(Teacher $teacher, Announcement $announcement): bool
    {
        return (int) $announcement->created_by === (int) $teacher->id
            && (int) $announcement->school_id === (int) $teacher->school_id;
    }

    public function create(Teacher $teacher, array $data, ?UploadedFile $attachment = null): Announcement
    {
        $target = $this->resolveTarget($teacher, $data);

        return Announcement::create([
            'title' => $data['title'],
            'content' => $data['content'],
            'school_id' => $teacher->school_id,
            'created_by' => $teacher->id,
            'important_note' => $data['important_note'] ?? null,
            'intended_audience' => $target['audience'],
            'class_available_id' => $target['class_id'],
            'subject_id' => $target['subject_id'],
            ...$this->attachmentFields($attachment),
        ]);
    }

    public function update(Teacher $teacher, Announcement $announcement, array $data, ?UploadedFile $attachment = null): void
    {
        $target = $this->resolveTarget($teacher, $data, 'edit_audience_type');

        $payload = [
            'title' => $data['title'],
            'content' => $data['body'],
            'important_note' => $data['important_note'] ?? null,
            'intended_audience' => $target['audience'],
            'class_available_id' => $target['class_id'],
            'subject_id' => $target['subject_id'],
        ];

        if ($attachment) {
            $this->deleteAttachment($announcement);
            $payload = array_merge($payload, $this->attachmentFields($attachment));
        }

        $announcement->update($payload);
    }

    public function delete(Announcement $announcement): void
    {
        $this->deleteAttachment($announcement);
        $announcement->delete();
    }

    private function resolveTarget(Teacher $teacher, array $data, string $audienceKey = 'audience_type'): array
    {
        $type = $data[$audienceKey];
        $audience = $this->audienceFromType($type);
        $context = $this->composeContext($teacher);

        if (in_array($type, ['all', 'all_students', 'all_teachers'], true)) {
            if (!$context['isHeadTeacher']) {
                throw ValidationException::withMessages(['audience_type' => 'Only the Head Teacher can post school-wide announcements.']);
            }

            return ['audience' => $audience, 'class_id' => null, 'subject_id' => null];
        }

        if ($type === 'by_class') {
            $classId = (int) ($context['classTeacherClass']?->id ?? 0);
            if (!$classId) {
                throw ValidationException::withMessages(['audience_type' => 'Only a Class Teacher can post to a class.']);
            }

            return ['audience' => $audience, 'class_id' => $classId, 'subject_id' => null];
        }

        if ($type === 'by_subject') {
            $assignmentId = (int) ($data['assignment_id'] ?? 0);
            $assignment = $context['assignedSubjects']->firstWhere('id', $assignmentId);
            if (!$assignment) {
                throw ValidationException::withMessages(['assignment_id' => 'Choose a class and subject you teach.']);
            }

            return [
                'audience' => $audience,
                'class_id' => $assignment->class_id,
                'subject_id' => $assignment->availablesubject_id,
            ];
        }

        throw ValidationException::withMessages(['audience_type' => 'Choose a valid audience.']);
    }

    private function teacherFeedQuery(Teacher $teacher)
    {
        $classId = $this->teacherContext->classTeacherAssignment($teacher)?->classAvailable?->id;
        $assignments = $this->teacherContext->assignedSubjectsFor($teacher);

        return Announcement::where('school_id', $teacher->school_id)
            ->where(function ($query) use ($teacher, $classId, $assignments) {
                $query->whereIn('intended_audience', [self::AUDIENCE_ALL, self::AUDIENCE_ALL_TEACHERS])
                    ->orWhere('created_by', $teacher->id);

                if ($classId) {
                    $query->orWhere(function ($classQuery) use ($classId) {
                        $classQuery->where('intended_audience', self::AUDIENCE_BY_CLASS)
                            ->where('class_available_id', $classId);
                    });
                }

                foreach ($assignments as $assignment) {
                    $query->orWhere(function ($subjectQuery) use ($assignment) {
                        $subjectQuery->where('intended_audience', self::AUDIENCE_BY_SUBJECT)
                            ->where('class_available_id', $assignment->class_id)
                            ->where('subject_id', $assignment->availablesubject_id);
                    });
                }
            });
    }

    private function attachmentFields(?UploadedFile $attachment): array
    {
        if (!$attachment) {
            return [
                'attachements' => null,
                'attachment_original_name' => null,
            ];
        }

        return [
            'attachements' => $attachment->store('attachments', 'public'),
            'attachment_original_name' => $attachment->getClientOriginalName(),
        ];
    }

    private function deleteAttachment(Announcement $announcement): void
    {
        if ($announcement->attachements) {
            Storage::disk('public')->delete($announcement->attachements);
        }
    }
}
