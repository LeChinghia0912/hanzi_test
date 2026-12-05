<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WordRelation extends Model
{
    use HasFactory;

    protected $table = 'word_relations';

    protected $fillable = [
        'word_id',
        'related_word',
        'relation_type',
        'source',
    ];

    public function word()
    {
        return $this->belongsTo(Word::class, 'word_id');
    }
}
