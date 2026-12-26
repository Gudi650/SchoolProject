<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HostelBed extends Model
{
    protected $fillable = ['hostel_room_id', 'bed_number', 'status'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function allocation(): HasOne
    {
        return $this->hasOne(HostelAllocation::class)->whereIn('status', ['reserved', 'checked_in']);
    }
}
