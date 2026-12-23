<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionPayment extends Model
{
    protected $fillable = [
        'school_id', 'student_id', 'student_enroll_detail_id', 'amount', 'payment_method', 'reference', 'notes', 'paid_at', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(studentEnrollDetails::class, 'student_enroll_detail_id');
    }
}
