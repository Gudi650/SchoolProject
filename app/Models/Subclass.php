<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subclass extends Model
{
    protected $fillable = [
        'subclass_name',
        'school_id',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'subclass_id');
    }
}
