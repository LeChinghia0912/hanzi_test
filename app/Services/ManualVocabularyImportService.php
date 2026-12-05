<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\ValidationException;

class ManualVocabularyImportService
{
    private $dictionary;
    private $ai;

    public function __construct(DictionaryEntryService $dictionary, VocabularyAiService $ai)
    {
        $this->dictionary = $dictionary;
        $this->ai = $ai;
    }

    public function import(array $input): array
    {
        $existing = $this->dictionary->findWord($input['word']);
        $level = (int) $input['hsk_level'];
        $word = $existing->simplified ?? $input['word'];
        $pinyin = ($existing->pinyin ?? '') ?: ($input['pinyin'] ?? '');
        $manualDefinition = $input['definition'] ?? '';
        $definition = $manualDefinition ?: ($existing ? $this->dictionary->context($existing)['definition'] : '');
        $examples = $this->manualExamples($input['examples'] ?? '');
        $related = $this->manualRelated($input['related_words'] ?? '', $word);
        $missing = array_keys(array_filter([
            'pinyin' => blank($pinyin),
            'definition' => blank($definition),
            'examples' => !$examples && (!$existing || $existing->examples->isEmpty()),
            'related_words' => !$related && (!$existing || ($existing->relations->isEmpty() && !$existing->related_suggestions)),
        ]));

        $generated = [];
        if ($missing && filled(config('services.gemini.key'))) {
            try {
                $generated = $this->ai->completeManualEntry([
                    'word' => $word, 'pinyin' => $pinyin, 'definition' => $definition, 'level' => $level,
                ], $missing) ?? [];
            } catch (ConnectionException | RequestException $exception) {
                // The administrator's input can still be saved if Gemini is unavailable.
            }
        }

        $pinyin = filled($pinyin) ? $pinyin : $this->text($generated['pinyin'] ?? null, 150);
        $aiDefinition = blank($definition) ? $this->text($generated['definition'] ?? null, 1500) : '';
        $errors = [];
        if (blank($pinyin)) {
            $errors['pinyin'] = 'Chưa tìm được pinyin. Hãy nhập pinyin trước khi lưu.';
        }
        if (blank($definition) && blank($aiDefinition)) {
            $errors['definition'] = 'Chưa tìm được nghĩa tiếng Việt. Hãy nhập nghĩa trước khi lưu.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $aiExamples = in_array('examples', $missing, true)
            ? $this->generatedExamples($generated['examples'] ?? null, $word, $existing->traditional ?? null) : [];
        $aiRelated = in_array('related_words', $missing, true)
            ? $this->generatedRelated($generated['related_words'] ?? null, $word, $existing->traditional ?? null) : [];
        $saved = $this->dictionary->saveManualEntry([
            'word' => $word,
            'hsk_level' => $level,
            'pinyin' => $pinyin,
            'definition' => $manualDefinition ?: $aiDefinition,
            'definition_source' => $manualDefinition !== '' ? 'admin_manual' : 'gemini',
            'examples' => $examples ?: $aiExamples,
            'example_source' => $examples ? 'admin_manual' : 'gemini',
            'related_words' => $related,
            'related_suggestions' => $aiRelated,
        ]);

        return [
            'word' => $saved->simplified,
            'missing_examples' => in_array('examples', $missing, true) && !$aiExamples,
            'missing_related' => in_array('related_words', $missing, true) && !$aiRelated,
        ];
    }

    private function manualExamples(string $text): array
    {
        $lines = $this->parts('/\R/u', $text);
        $examples = [];
        foreach ($lines as $line) {
            [$sentence, $pinyin, $translation] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            if (!$this->hasHanzi($sentence) || mb_strlen($sentence) > 500
                || mb_strlen($pinyin) > 500 || mb_strlen($translation) > 1000 || count($lines) > 8) {
                throw ValidationException::withMessages(['examples' => 'Nhập tối đa 8 câu ví dụ tiếng Trung, mỗi câu trên một dòng.']);
            }
            $examples[] = ['sentence_cn' => $sentence, 'pinyin' => $pinyin, 'sentence_vi' => $translation];
        }

        return $examples;
    }

    private function manualRelated(string $text, string $word): array
    {
        $related = array_values(array_diff($this->parts('/[,，;；、\r\n]+/u', $text), [$word]));
        foreach ($related as $term) {
            if (!$this->hasHanzi($term) || mb_strlen($term) > 100 || count($related) > 8) {
                throw ValidationException::withMessages(['related_words' => 'Nhập tối đa 8 từ liên quan bằng chữ Hán.']);
            }
        }

        return $related;
    }

    private function generatedExamples($data, string $word, ?string $traditional): array
    {
        $examples = [];
        foreach (array_slice(is_array($data) ? $data : [], 0, 2) as $entry) {
            $sentence = $this->text($entry['sentence_cn'] ?? null, 500);
            $pinyin = $this->text($entry['pinyin'] ?? null, 500);
            $translation = $this->text($entry['sentence_vi'] ?? null, 1000);
            if ($pinyin !== '' && $translation !== '' && $this->hasHanzi($sentence)
                && (mb_strpos($sentence, $word) !== false || ($traditional && mb_strpos($sentence, $traditional) !== false))) {
                $examples[$sentence] = ['sentence_cn' => $sentence, 'pinyin' => $pinyin, 'sentence_vi' => $translation];
            }
        }

        return array_values($examples);
    }

    private function generatedRelated($data, string $word, ?string $traditional): array
    {
        $related = [];
        foreach (array_slice(is_array($data) ? $data : [], 0, 8) as $entry) {
            $hanzi = $this->text($entry['hanzi'] ?? null, 100);
            $pinyin = $this->text($entry['pinyin'] ?? null, 150);
            $meaning = $this->text($entry['meaning_vi'] ?? null, 1000);
            if ($this->hasHanzi($hanzi) && $hanzi !== $word && $hanzi !== $traditional && $pinyin !== '' && $meaning !== '') {
                $related[$hanzi] = ['hanzi' => $hanzi, 'pinyin' => $pinyin, 'meaning_vi' => $meaning];
            }
        }

        return array_values($related);
    }

    private function parts(string $pattern, string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split($pattern, $value)))));
    }

    private function text($value, int $max): string
    {
        return is_string($value) && mb_strlen(trim($value)) <= $max ? trim($value) : '';
    }

    private function hasHanzi(string $text): bool
    {
        return preg_match('/\p{Han}/u', $text) && !preg_match('/[\p{Cc}<>]/u', $text);
    }
}
