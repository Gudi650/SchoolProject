<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentSetting extends Model
{
    protected $fillable = ['school_id', 'applications_open', 'academic_year'];

    protected $casts = ['applications_open' => 'boolean'];

    public static function forSchool(?int $schoolId): self
    {
        return static::firstOrCreate(
            ['school_id' => $schoolId],
            ['applications_open' => true, 'academic_year' => now()->year.'-'.(now()->year + 1)]
        );
    }
}
