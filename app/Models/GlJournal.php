<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GlJournal extends Model
{
    protected $fillable = ['school_id', 'posted_on', 'description', 'source', 'source_id', 'created_by'];

    protected $casts = ['posted_on' => 'date'];

    public function lines(): HasMany
    {
        return $this->hasMany(GlJournalLine::class, 'journal_id');
    }
}
