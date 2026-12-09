<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartOfSpeech extends Model
{
    protected $table = 'parts_of_speech';
    protected $fillable = ['name'];

    private const ABBREVIATIONS = [
        'cụm từ' => 'phr.',
        'danh từ' => 'n.',
        'đại từ' => 'pron.',
        'động từ' => 'v.',
        'động từ khuyết thiếu' => 'aux.',
        'giới từ' => 'prep.',
        'hậu tố' => 'suf.',
        'liên từ' => 'conj.',
        'lượng từ' => 'clf.',
        'phó từ' => 'adv.',
        'số lượng' => 'quant.',
        'số từ' => 'num.',
        'thán từ' => 'interj.',
        'tiền tố' => 'pref.',
        'tính từ' => 'adj.',
        'trạng từ' => 'adv.',
        'trợ từ' => 'part.',
    ];

    public static function abbreviation(string $label): ?string
    {
        return self::ABBREVIATIONS[mb_strtolower(trim($label))] ?? null;
    }

    public static function forMeaning(?string $pos, ?string $definition): array
    {
        $labels = self::labels([$pos]);
        if (!preg_match('/^\s*[（(]([^()（）]+)[）)]/u', $definition ?? '', $matches)) {
            return $labels;
        }

        $tags = self::labels(preg_split('/[,;\/]/u', $matches[1]));
        $tags = array_filter($tags, fn ($tag) => self::abbreviation($tag) !== null);

        return self::labels(array_merge($labels, $tags));
    }

    public static function labels(iterable $values): array
    {
        $labels = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                continue;
            }
            foreach (explode('/', $value) as $label) {
                $label = trim($label);
                if ($label !== '') {
                    $labels[mb_strtolower($label)] ??= mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1);
                }
            }
        }

        return array_values($labels);
    }

    public function words()
    {
        return $this->belongsToMany(Word::class, 'part_of_speech_word');
    }
}
