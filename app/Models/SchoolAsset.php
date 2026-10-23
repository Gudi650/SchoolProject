<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SchoolAsset extends Model
{
    public const CATEGORIES = ['building', 'vehicle', 'furniture', 'equipment', 'other'];

    protected $fillable = [
        'school_id', 'name', 'category', 'cost', 'useful_life_years', 'salvage',
        'acquired_at', 'location', 'notes', 'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'cost' => 'float',
        'salvage' => 'float',
        'acquired_at' => 'date',
    ];

    public function bookValue($asOf = null): float
    {
        if ($this->status !== 'in_use') {
            return 0;
        }
        $cost = (float) $this->cost;
        $salvage = min($cost, max(0, (float) $this->salvage));
        $life = max(1, (int) $this->useful_life_years);
        $asOf = Carbon::parse($asOf ?? today())->startOfDay();
        $start = $this->acquired_at?->copy()->startOfDay();
        if (! $start || $asOf->lte($start)) {
            return round($cost, 2);
        }
        $years = min($life, $start->diffInDays($asOf) / 365.25);
        $accum = (($cost - $salvage) / $life) * $years;

        return round(max($salvage, $cost - $accum), 2);
    }

    public static function inUseNet(int $schoolId, $asOf = null): float
    {
        return (float) static::where('school_id', $schoolId)->where('status', 'in_use')->get()
            ->sum(fn (self $a) => $a->bookValue($asOf));
    }
}
