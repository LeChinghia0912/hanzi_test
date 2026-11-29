<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WordPronunciation extends Model
{
    use HasFactory;

    protected $table = 'word_pronunciations';

    protected $fillable = [
        'word_id',
        'ipa',
        'region',
        'audio_url',
    ];

    public function word()
    {
        return $this->belongsTo(Word::class, 'word_id');
    }
}
