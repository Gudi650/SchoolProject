<?php

namespace App\Models;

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

    public function isCapitalized(): bool
    {
        return GlJournal::where('source', 'asset_opening')->where('source_id', $this->id)->exists()
            || BankTransaction::where('source', 'asset_purchase')->where('source_id', $this->id)->exists();
    }

    public function accumDep(): float
    {
        $id = GlAccount::where('code', '1510')->value('id');
        if (! $id) {
            return 0;
        }

        return (float) GlJournalLine::where('gl_account_id', $id)
            ->whereHas('journal', fn ($j) => $j->where('source', 'depreciation')->where('source_id', $this->id))
            ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as t')
            ->value('t');
    }

    public function bookValue($asOf = null): float
    {
        if ($this->status !== 'in_use') {
            return 0;
        }
        $cost = (float) $this->cost;
        $salvage = min($cost, max(0, (float) $this->salvage));
        if (! $this->isCapitalized()) {
            return round($cost, 2);
        }

        return round(max($salvage, $cost - $this->accumDep()), 2);
    }

    public static function inUseNet(int $schoolId, $asOf = null): float
    {
        return (float) static::where('school_id', $schoolId)->where('status', 'in_use')->get()
            ->sum(fn (self $a) => $a->bookValue($asOf));
    }
}
