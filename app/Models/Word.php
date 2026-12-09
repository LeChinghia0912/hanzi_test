<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Word extends Model
{
    use HasFactory;

    protected $table = 'words';

    protected $fillable = [
        'simplified',
        'traditional',
        'pinyin',
        'pinyin_clean',
        'sino_vietnamese',
        'radical',
        'stroke_count',
        'hsk_level',
        'frequency_rank',
        'audio_url',
        'source',
        'is_verified',
    ];

    protected $casts = [
        'stroke_count' => 'integer',
        'hsk_level' => 'integer',
        'frequency_rank' => 'integer',
        'is_verified' => 'boolean',
        'dictionary_explanation' => 'array',
        'related_suggestions' => 'array',
    ];

    /**
     * Danh sách các tầng nghĩa
     */
    public function meanings()
    {
        return $this->hasMany(Meaning::class, 'word_id')->orderBy('order_num', 'asc');
    }

    public function partsOfSpeech()
    {
        return $this->belongsToMany(PartOfSpeech::class, 'part_of_speech_word');
    }

    public function partOfSpeechLabels(): array
    {
        $meaningLabels = $this->meanings->flatMap(fn (Meaning $meaning) => PartOfSpeech::forMeaning($meaning->pos, $meaning->definition_vi));

        return PartOfSpeech::labels($this->partsOfSpeech->pluck('name')->concat($meaningLabels));
    }

    /**
     * Danh sách câu ví dụ
     */
    public function examples()
    {
        return $this->hasMany(Example::class, 'word_id')->orderBy('id');
    }

    /**
     * Phiên âm IPA & phương ngữ
     */
    public function pronunciations()
    {
        return $this->hasMany(WordPronunciation::class, 'word_id');
    }

    /**
     * Từ liên quan, đồng nghĩa, trái nghĩa, từ phái sinh
     */
    public function relations()
    {
        return $this->hasMany(WordRelation::class, 'word_id');
    }

    /**
     * Danh sách các sổ tay / bài học chứa từ này
     */
    public function notebooks()
    {
        return $this->belongsToMany(Notebook::class, 'notebook_words', 'word_id', 'notebook_id')
            ->withPivot('order_num', 'custom_pinyin', 'custom_meaning')
            ->withTimestamps();
    }
}
