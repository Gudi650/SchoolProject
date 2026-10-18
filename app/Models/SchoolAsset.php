<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolAsset extends Model
{
    public const CATEGORIES = ['building', 'vehicle', 'furniture', 'equipment', 'other'];

    protected $fillable = [
        'school_id', 'name', 'category', 'cost', 'acquired_at', 'location', 'notes', 'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'cost' => 'float',
        'acquired_at' => 'date',
    ];
}
