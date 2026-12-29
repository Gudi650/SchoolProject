<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class studentEnrollDetails extends Model
{
    protected $fillable = [
        'student_enrollment_id',
        'admission_date',
        'grade_applied_for',
        'class_id',
        'previous_school_name',
        'academic_records',
        'transfer_certificate',
        'birth_certificate',
        'reports_card',
        'previous_grades',
        'status',
        'student_id',
    ];

    public function studentEnrollment()
    {
        return $this->belongsTo(studentEnrollment::class, 'student_enrollment_id', 'student_enrollment_id');
    }

    public function classAvailable()
    {
        return $this->belongsTo(ClassAvailable::class, 'class_id');
    }

    public function gradeLabel(): string
    {
        return $this->classAvailable->name ?? $this->grade_applied_for ?? '—';
    }
}
