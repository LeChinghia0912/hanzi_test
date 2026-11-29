<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notebook extends Model
{
    use HasFactory;

    protected $table = 'notebooks';

    protected $fillable = [
        'title',
        'slug',
        'type',
        'level',
        'description',
        'thumbnail',
        'total_words',
        'source',
        'is_public',
    ];

    protected $casts = [
        'level' => 'integer',
        'total_words' => 'integer',
        'is_public' => 'boolean',
    ];

    /**
     * Danh sách từ vựng thuộc sổ tay / bài học này
     */
    public function words()
    {
        return $this->belongsToMany(Word::class, 'notebook_words', 'notebook_id', 'word_id')
            ->withPivot('order_num', 'custom_pinyin', 'custom_meaning')
            ->withTimestamps()
            ->orderBy('notebook_words.order_num', 'asc');
    }

    /**
     * Thêm từ vào sổ tay kèm thứ tự
     */
    public function attachWord($wordId, $orderNum = null, $customPinyin = null, $customMeaning = null)
    {
        if ($orderNum === null) {
            $orderNum = $this->words()->count() + 1;
        }

        $this->words()->syncWithoutDetaching([
            $wordId => [
                'order_num' => $orderNum,
                'custom_pinyin' => $customPinyin,
                'custom_meaning' => $customMeaning,
            ]
        ]);

        $this->update(['total_words' => $this->words()->count()]);
    }
}
