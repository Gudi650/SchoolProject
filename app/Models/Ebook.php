<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ebook extends Model
{
    protected $fillable = [
        'source', 'source_id', 'title', 'author', 'subject', 'level',
        'cover_url', 'read_url', 'embed_url',
    ];
}
