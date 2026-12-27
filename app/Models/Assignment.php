<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $fillable = [
        'title',
        'description',
        'due_date',
        'school_id',
        'teacher_id',
        'class-available_id',
        'subject_id',
        'attachment',
        'status',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function classAvailable()
    {
        return $this->belongsTo(ClassAvailable::class, 'class-available_id');
    }

    public function subject()
    {
        return $this->belongsTo(availablesubject::class, 'subject_id');
    }

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class, 'assignment_id');
    }

    public function displayStatus(): string
    {
        if ($this->status === 'draft') {
            return 'draft';
        }

        if ($this->status === 'closed') {
            return 'closed';
        }

        if ($this->due_date?->isToday()) {
            return 'due_today';
        }

        if ($this->due_date?->isPast()) {
            return 'overdue';
        }

        return 'open';
    }

    public function displayLabel(): string
    {
        return match ($this->displayStatus()) {
            'draft' => 'Draft',
            'closed' => 'Closed',
            'due_today' => 'Due today',
            'overdue' => 'Overdue',
            default => 'Open',
        };
    }
}
