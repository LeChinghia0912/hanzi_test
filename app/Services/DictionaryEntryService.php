<?php

namespace App\Services;

use App\Models\Example;
use App\Models\Word;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DictionaryEntryService
{
    public function linkedWords(string $term, string $direction): Builder
    {
        return Word::query()->select('words.*')
            ->join('dictionary_search_terms as search_term', 'search_term.word_id', '=', 'words.id')
            ->where('search_term.direction', $direction)
            ->where('search_term.term_hash', $this->termHash($term))
            ->orderBy('search_term.position')->orderBy('words.id');
    }

    public function findWord(string $term): ?Word
    {
        return Word::where('simplified', $term)->first()
            ?? Word::where('traditional', $term)->first()
            ?? $this->linkedWords($term, 'zh-vi')->first();
    }

    public function translations(string $term, string $direction): array
    {
        $words = $this->linkedWords($term, $direction)->with('meanings')->get();
        if ($words->isEmpty() && $direction === 'zh-vi') {
            $word = $this->findWord($term);
            if ($word) {
                $words->push($word->load('meanings'));
            }
        }

        return $words->flatMap(function (Word $word) use ($direction) {
            $definitions = $word->meanings->pluck('definition_vi')->filter(fn ($text) => filled($text))->unique()->values();
            if ($direction === 'vi-zh' && $definitions->isNotEmpty()) {
                $definitions = collect([$definitions->implode('; ')]);
            }

            return $definitions->map(fn ($definition) => [
                'hanzi' => $word->simplified,
                'pinyin' => $word->pinyin ?? '',
                'meaning_vi' => $definition,
            ]);
        })->take(3)->values()->all();
    }

    public function saveTranslations(string $term, string $direction, array $translations): void
    {
        if ($translations === []) {
            return;
        }

        $entries = [];
        foreach ($translations as $index => $translation) {
            $hanzi = trim($translation['hanzi']);
            $entries[$hanzi] = $entries[$hanzi] ?? [
                'pinyin' => trim($translation['pinyin']), 'position' => $index, 'meanings' => [],
            ];
            $entries[$hanzi]['meanings'][] = ['definition_vi' => trim($translation['meaning_vi'])];
        }
        ksort($entries);

        DB::transaction(function () use ($term, $direction, $entries) {
            foreach ($entries as $hanzi => $entry) {
                $word = $this->storeWord($hanzi, $entry['pinyin'], $entry['meanings'], 'gemini');
                $this->link($term, $direction, $word, $entry['position']);
            }
        }, 3);
    }

    public function saveRemoteLookup(string $term, array $data): void
    {
        if (empty($data['exists']) || !is_array($data['results'] ?? null)) {
            return;
        }

        $hanzi = is_string($data['word'] ?? null) ? trim($data['word']) : $term;
        if (!preg_match('/\p{Han}/u', $hanzi) || mb_strlen($hanzi) > 100) {
            return;
        }

        $definitions = [];
        $pinyin = '';
        $wordFields = [];
        $pronunciations = [];
        $relations = [];
        foreach ($data['results'] as $result) {
            if (!is_array($result) || ($result['lang_code'] ?? 'zh') !== 'zh') {
                continue;
            }
            if ($pinyin === '' && is_string($result['pinyin'] ?? null)) {
                $pinyin = trim($result['pinyin']);
            }
            if (is_string($result['sino_vietnamese'] ?? null) && filled($result['sino_vietnamese'])) {
                $wordFields['sino_vietnamese'] = mb_substr(trim($result['sino_vietnamese']), 0, 150);
            }
            $level = filter_var($result['hsk_level'] ?? null, FILTER_VALIDATE_INT);
            if ($level >= 1 && $level <= 9) {
                $wordFields['hsk_level'] = $level;
            }
            foreach (is_array($result['pronunciations'] ?? null) ? $result['pronunciations'] : [] as $pronunciation) {
                if (is_string($pronunciation['ipa'] ?? null) && filled($pronunciation['ipa'])) {
                    $pronunciations[] = [
                        'ipa' => mb_substr(trim($pronunciation['ipa']), 0, 100),
                        'region' => is_string($pronunciation['region'] ?? null) ? mb_substr($pronunciation['region'], 0, 50) : 'Mandarin',
                    ];
                }
            }
            foreach (is_array($result['relations'] ?? null) ? $result['relations'] : [] as $relation) {
                if (is_string($relation['related_word'] ?? null) && filled($relation['related_word'])
                    && mb_strlen(trim($relation['related_word'])) <= 100) {
                    $relations[] = [
                        'related_word' => trim($relation['related_word']),
                        'relation_type' => is_string($relation['relation_type'] ?? null) ? mb_substr($relation['relation_type'], 0, 50) : 'related',
                    ];
                }
            }
            foreach (is_array($result['meanings'] ?? null) ? $result['meanings'] : [] as $meaning) {
                if (!is_string($meaning['definition'] ?? null) || blank($meaning['definition'])) {
                    continue;
                }
                $definition = trim($meaning['definition']);
                $definitions[$definition] = $definitions[$definition] ?? [
                    'definition_vi' => $definition,
                    'pos' => is_string($meaning['pos'] ?? null) ? mb_substr($meaning['pos'], 0, 50) : null,
                    'example' => is_string($meaning['example'] ?? null) ? trim($meaning['example']) : '',
                    'example_pinyin' => is_string($meaning['example_pinyin'] ?? null) ? trim($meaning['example_pinyin']) : null,
                    'example_vi' => is_string($meaning['example_vi'] ?? null) ? trim($meaning['example_vi']) : '',
                ];
            }
        }
        if ($definitions === []) {
            return;
        }

        DB::transaction(function () use ($term, $hanzi, $pinyin, $definitions, $wordFields, $pronunciations, $relations) {
            $word = $this->storeWord($hanzi, $pinyin, array_values($definitions), 'dictionary_api');
            foreach ($wordFields as $field => $value) {
                if (blank($word->{$field})) {
                    $word->{$field} = $value;
                }
            }
            if ($word->isDirty()) {
                $word->save();
            }
            foreach ($pronunciations as $pronunciation) {
                $word->pronunciations()->firstOrCreate($pronunciation);
            }
            foreach ($relations as $relation) {
                $word->relations()->firstOrCreate($relation);
            }
            $this->link($term, 'zh-vi', $word, 0);
        }, 3);
    }

    public function examples(Word $word): array
    {
        return $word->examples->map(fn (Example $example) => [
            'sentence_cn' => $example->sentence_cn,
            'pinyin' => $example->sentence_pinyin ?? '',
            'sentence_vi' => $example->sentence_vi,
        ])->all();
    }

    public function saveExamples(Word $word, array $examples): array
    {
        return DB::transaction(function () use ($word, $examples) {
            $current = Word::lockForUpdate()->find($word->id);
            if (!$current) {
                return $examples;
            }

            if ($current->examples->isEmpty()) {
                foreach ($examples as $example) {
                    $sentence = trim($example['sentence_cn']);
                    $current->examples()->firstOrCreate(['sentence_hash' => $this->sentenceHash($sentence)], [
                        'sentence_cn' => $sentence,
                        'sentence_pinyin' => trim($example['pinyin']),
                        'sentence_vi' => trim($example['sentence_vi']),
                        'source' => 'gemini',
                    ]);
                }
                $current->load('examples');
            }

            return $this->examples($current);
        }, 3);
    }

    public function remember(Word $word, string $column, array $content): array
    {
        Word::whereKey($word->id)->whereNull($column)->update([$column => json_encode($content, JSON_THROW_ON_ERROR)]);

        return $word->fresh()->{$column} ?? $content;
    }

    public function detail(Word $word, array $related = []): array
    {
        $word->loadMissing(['meanings.examples', 'examples', 'pronunciations', 'relations']);

        return [
            'exists' => true,
            'word' => $word->simplified,
            'related' => $related,
            'related_suggestions' => $word->related_suggestions,
            'results' => [[
                'lang_code' => 'zh',
                'lang_name' => 'Tiếng Trung Quốc',
                'pinyin' => $word->pinyin,
                'sino_vietnamese' => $word->sino_vietnamese,
                'hsk_level' => $word->hsk_level,
                'audio' => $word->audio_url ?: '/api/v1/tts?word='.urlencode($word->simplified).'&lang=zh',
                'explanation' => $word->dictionary_explanation,
                'examples' => $this->examples($word),
                'meanings' => $word->meanings->map(fn ($meaning) => [
                    'pos' => $meaning->pos,
                    'definition' => $meaning->definition_vi,
                    'example' => $meaning->examples->first()->sentence_cn ?? null,
                ])->all(),
                'pronunciations' => $word->pronunciations->map->only(['ipa', 'region'])->all(),
                'relations' => $word->relations->map->only(['related_word', 'relation_type'])->all(),
            ]],
        ];
    }

    public function context(Word $word): array
    {
        return [
            'word' => $word->simplified,
            'pinyin' => $word->pinyin ?? '',
            'definition' => $word->meanings->pluck('definition_vi')->filter()->unique()->implode('; '),
            'level' => min(6, (int) $word->hsk_level),
        ];
    }

    private function storeWord(string $hanzi, string $pinyin, array $definitions, string $source): Word
    {
        $word = Word::where('simplified', $hanzi)->first() ?? Word::where('traditional', $hanzi)->first();
        if (!$word) {
            Word::query()->insertOrIgnore([
                'simplified' => $hanzi, 'source' => $source, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $word = $word
            ? Word::lockForUpdate()->findOrFail($word->id)
            : Word::where('simplified', $hanzi)->lockForUpdate()->firstOrFail();

        if (blank($word->pinyin) && $pinyin !== '') {
            $word->update(['pinyin' => mb_substr($pinyin, 0, 150), 'pinyin_clean' => mb_substr(Str::ascii($pinyin), 0, 150)]);
        }
        if (!$word->meanings()->lockForUpdate()->get()->contains(fn ($meaning) => filled($meaning->definition_vi))) {
            foreach (array_slice($definitions, 0, 255) as $index => $definition) {
                $meaning = $word->meanings()->firstOrCreate(['definition_vi' => $definition['definition_vi']], [
                    'pos' => $definition['pos'] ?? null, 'source' => $source, 'order_num' => $index + 1,
                ]);
                if (!empty($definition['example'])) {
                    $sentence = $definition['example'];
                    $word->examples()->firstOrCreate(['sentence_hash' => $this->sentenceHash($sentence)], [
                        'sentence_cn' => $sentence, 'sentence_vi' => $definition['example_vi'],
                        'sentence_pinyin' => $definition['example_pinyin'], 'meaning_id' => $meaning->id, 'source' => $source,
                    ]);
                }
            }
        }

        return $word;
    }

    private function link(string $term, string $direction, Word $word, int $position): void
    {
        DB::table('dictionary_search_terms')->insertOrIgnore([
            'direction' => $direction, 'term_hash' => $this->termHash($term), 'word_id' => $word->id, 'position' => $position,
        ]);
    }

    private function termHash(string $term): string
    {
        $term = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $term)));
        return hash('sha256', class_exists(\Normalizer::class) ? (\Normalizer::normalize($term) ?: $term) : $term);
    }

    private function sentenceHash(string $sentence): string
    {
        return hash('sha256', trim(preg_replace('/\s+/u', ' ', $sentence)));
    }
}
