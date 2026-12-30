<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'content',
        'school_id',
        'created_by',
        'class_available_id',
        'subject_id',
        'attachements',
        'intended_audience',
        'attachment_original_name',
        'important_note',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'created_by');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function classAvailable()
    {
        return $this->belongsTo(ClassAvailable::class, 'class_available_id');
    }

    public function subject()
    {
        return $this->belongsTo(availablesubject::class, 'subject_id');
    }
}
