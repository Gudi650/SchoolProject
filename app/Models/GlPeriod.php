<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlPeriod extends Model
{
    public $timestamps = false;

    protected $fillable = ['school_id', 'year', 'month', 'closed_at', 'closed_by'];

    protected $casts = ['closed_at' => 'datetime'];

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }
}
