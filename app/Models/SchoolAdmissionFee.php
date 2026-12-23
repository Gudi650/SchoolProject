<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolAdmissionFee extends Model
{
    protected $fillable = ['school_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];
}
