<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class HostelBuilding extends Model
{
    protected $fillable = ['school_id', 'name', 'code', 'gender', 'floors', 'status'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function beds(): HasManyThrough
    {
        return $this->hasManyThrough(HostelBed::class, HostelRoom::class);
    }
}
