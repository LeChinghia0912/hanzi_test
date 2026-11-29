<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartOfSpeech extends Model
{
    protected $table = 'parts_of_speech';
    protected $fillable = ['name'];

    public function words()
    {
        return $this->belongsToMany(Word::class, 'part_of_speech_word');
    }
}
