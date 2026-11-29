<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meaning extends Model
{
    use HasFactory;

    protected $table = 'meanings';

    protected $fillable = [
        'word_id',
        'pos',
        'definition_vi',
        'definition_en',
        'order_num',
        'source',
    ];

    protected $casts = [
        'order_num' => 'integer',
    ];

    public function word()
    {
        return $this->belongsTo(Word::class, 'word_id');
    }

    public function examples()
    {
        return $this->hasMany(Example::class, 'meaning_id');
    }
}
