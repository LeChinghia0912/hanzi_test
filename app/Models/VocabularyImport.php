<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VocabularyImport extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'result' => 'array', 'level' => 'integer',
        'expires_at' => 'datetime', 'imported_at' => 'datetime'];
}
