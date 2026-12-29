<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class studentEnrollment extends Model
{
    protected $fillable = [
        'student_enrollment_id',
        'previous_school_name',
        'fname',
        'lname',
        'mname',
        'gender',
        'date_of_birth',
        'email',
        'phone',
        'street',
        'ward',
        'city',
        'district',
        'school_id',
        'student_profile_picture',
        'parent_enrollment_id',
        'status',
    ];

    public function parentEnrollment()
    {
        return $this->belongsTo(parentEnrolllment::class, 'parent_enrollment_id');
    }

    public function studentEnrollDetails()
    {
        return $this->hasOne(studentEnrollDetails::class, 'student_enrollment_id', 'student_enrollment_id');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
