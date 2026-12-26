<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelRoom extends Model
{
    protected $fillable = ['school_id', 'hostel_building_id', 'room_number', 'floor', 'capacity', 'status'];

    public function building(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function beds(): HasMany
    {
        return $this->hasMany(HostelBed::class);
    }
}
