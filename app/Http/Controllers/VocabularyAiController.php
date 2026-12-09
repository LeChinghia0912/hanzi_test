<?php

namespace App\Http\Controllers;

use App\Models\PartOfSpeech;
use App\Services\DictionaryEntryService;
use App\Services\VocabularyAiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

class VocabularyAiController extends Controller
{
    private $entries;

    public function __construct(DictionaryEntryService $entries)
    {
        $this->entries = $entries;
    }

    public function examples(Request $request, VocabularyAiService $service)
    {
        $input = $this->validateWord($request);
        $word = $this->entries->findWord($input['word']);
        if ($word && ($examples = $this->entries->examples($word)) !== []) {
            return response()->json(['examples' => $examples]);
        }

        return $this->generate($word ? $this->entries->context($word) : $input, function ($context) use ($service, $word) {
            $examples = $service->examples($context);

            return $word && $examples !== null ? $this->entries->saveExamples($word, $examples) : $examples;
        }, 'examples', 'ví dụ');
    }

    public function explanation(Request $request, VocabularyAiService $service)
    {
        $input = $this->validateWord($request);
        $request->validate(['include_details' => 'sometimes|boolean']);
        $present = function (array $explanation) use ($request) {
            $payload = ['explanation' => $explanation];
            if ($request->boolean('include_details')) {
                $senses = $explanation['senses'];
                $payload['usage_html'] = view('components.dictionary-senses', ['senses' => $senses, 'examplesOnly' => false])->render();
                $payload['examples_html'] = view('components.dictionary-senses', ['senses' => $senses, 'examplesOnly' => true])->render();
                $payload['parts_of_speech_html'] = view('components.dictionary-part-of-speech', [
                    'labels' => PartOfSpeech::labels(array_column($senses, 'part_of_speech')),
                ])->render();
            }

            return $payload;
        };
        $word = $this->entries->findWord($input['word']);
        if ($word && !empty($word->dictionary_explanation['senses'])) {
            return response()->json($present($word->dictionary_explanation));
        }

        return $this->generate($word ? $this->entries->explanationContext($word) : $input, function ($context) use ($service, $word) {
            $explanation = $service->explanation($context);

            return $word && $explanation !== null ? $this->entries->saveExplanation($word, $explanation) : $explanation;
        }, 'explanation', 'giải nghĩa', $present);
    }

    public function translation(Request $request, VocabularyAiService $service)
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:100', 'regex:/[\p{Han}\p{Latin}]/u'],
            'direction' => ['required', 'in:zh-vi,vi-zh'],
        ]);
        $request->validate(['include_details' => 'sometimes|boolean']);

        $present = $data['direction'] === 'zh-vi' && $request->boolean('include_details')
            ? fn (array $translations) => $this->translationDetails($data['word'], $translations)
            : null;

        $translations = $this->entries->translations($data['word'], $data['direction']);
        if ($translations !== []) {
            return response()->json($present ? $present($translations) : ['translations' => $translations]);
        }

        return $this->generate($data, function ($query) use ($service) {
            $translations = $service->translation($query);
            if ($translations !== null) {
                $this->entries->saveTranslations($query['word'], $query['direction'], $translations);
            }

            return $translations;
        }, 'translations', 'tra cứu', $present);
    }

    private function translationDetails(string $word, array $translations): array
    {
        $payload = ['translations' => $translations];
        if ($translations === []) {
            return $payload;
        }

        $entry = $this->entries->findWord($word);
        if ($entry) {
            $payload['details_html'] = view('pages.dictionary.word-details', [
                'data' => $this->entries->detail($entry),
            ])->render();
        }

        return $payload;
    }

    public function relatedWords(Request $request, VocabularyAiService $service)
    {
        $input = $this->validateWord($request);
        $known = $request->validate(['known_words' => 'array|max:4', 'known_words.*' => 'string|max:100|distinct']);
        $excluded = $known['known_words'] ?? [];
        $word = $this->entries->findWord($input['word']);
        $present = fn (array $related) => ['related_words' => array_slice(array_values(array_filter(
            $related, fn ($entry) => !in_array(trim($entry['hanzi']), $excluded, true)
        )), 0, 8 - count($excluded))];
        if ($word && $word->related_suggestions !== null) {
            return response()->json($present($word->related_suggestions));
        }

        return $this->generate($word ? $this->entries->context($word) : $input + $known, function ($context) use ($service, $word) {
            $related = $service->relatedWords($context);
            if (!$word || $related === null) {
                return $related;
            }
            $related = array_values(array_filter($related, fn ($entry) => !in_array(trim($entry['hanzi']),
                [$word->simplified, $word->traditional], true)));

            return $this->entries->remember($word, 'related_suggestions', $related);
        }, 'related_words', 'tìm từ liên quan', $present);
    }

    private function validateWord(Request $request): array
    {
        return $request->validate([
            'word' => ['required', 'string', 'max:100', 'regex:/\p{Han}/u'],
            'pinyin' => ['nullable', 'string', 'max:255'],
            'definition' => ['nullable', 'string', 'max:5000'],
            'level' => ['required', 'integer', 'between:0,6'],
        ]);
    }

    private function generate(array $data, callable $generate, string $key, string $label, ?callable $present = null)
    {
        if (blank(config('services.gemini.key'))) {
            return response()->json([
                'errors' => [$key => ["Tính năng {$label} AI chưa được cấu hình với Gemini."]],
                'retryable' => false,
            ], 503);
        }

        $retryable = true;
        try {
            $content = $generate($data);
        } catch (ConnectionException | RequestException $exception) {
            if ($exception instanceof RequestException && $exception->response->status() === 429) {
                return response()->json([
                    'errors' => [$key => ["Tính năng {$label} AI đang tạm dừng vì Gemini đã đạt giới hạn sử dụng."]],
                    'retryable' => false,
                ], 503);
            }
            $retryable = $exception instanceof ConnectionException || $exception->response->serverError()
                || $exception->response->status() === 408;
            $content = null;
        }

        if ($content === null) {
            return response()->json([
                'errors' => [$key => ["Chưa tải được {$label} AI. Vui lòng thử lại."]],
                'retryable' => $retryable,
            ], 502);
        }

        return response()->json($present ? $present($content) : [$key => $content]);
    }
}
