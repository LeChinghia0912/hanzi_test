<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Example extends Model
{
    use HasFactory;

    protected $table = 'examples';

    protected $fillable = [
        'word_id',
        'meaning_id',
        'sentence_cn',
        'sentence_pinyin',
        'sentence_vi',
        'audio_url',
        'source',
        'sentence_hash',
    ];

    public function word()
    {
        return $this->belongsTo(Word::class, 'word_id');
    }

    public function meaning()
    {
        return $this->belongsTo(Meaning::class, 'meaning_id');
    }
}
