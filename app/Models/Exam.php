<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $fillable = [
        'school_id',
        'created_by',
        'name',
        'term',
        'exam_date',
        'status',
    ];

    protected $casts = [
        'exam_date' => 'date',
    ];

    public function classes()
    {
        return $this->belongsToMany(ClassAvailable::class, 'exam_class', 'exam_id', 'class_id');
    }

    public function results()
    {
        return $this->hasMany(ExamResults::class, 'exam_id');
    }

    public function generatedResults()
    {
        return $this->hasMany(GeneratedResults::class, 'exam_id');
    }

    public function creator()
    {
        return $this->belongsTo(Teacher::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function label(): string
    {
        return $this->name . ' · ' . $this->term;
    }
}
