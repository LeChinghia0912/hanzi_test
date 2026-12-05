<?php

namespace App\Http\Controllers;

use App\Services\VocabularyAiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

class VocabularyAiController extends Controller
{
    public function examples(Request $request, VocabularyAiService $service)
    {
        return $this->generate($this->validateWord($request), [$service, 'examples'], 'examples', 'ví dụ');
    }

    public function explanation(Request $request, VocabularyAiService $service)
    {
        return $this->generate($this->validateWord($request), [$service, 'explanation'], 'explanation', 'giải nghĩa');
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

        return $this->generate($data, [$service, 'translation'], 'translations', 'tra cứu', $present);
    }

    private function translationDetails(string $word, array $translations): array
    {
        $payload = ['translations' => $translations];
        if ($translations === []) {
            return $payload;
        }

        $payload['details_html'] = view('pages.dictionary.word-details', [
            'data' => [
                'word' => $word,
                'results' => [[
                    'pinyin' => $translations[0]['pinyin'],
                    'meanings' => array_map(fn ($entry) => ['definition' => $entry['meaning_vi']], $translations),
                ]],
            ],
        ])->render();

        return $payload;
    }

    public function relatedWords(Request $request, VocabularyAiService $service)
    {
        $word = $this->validateWord($request);
        $known = $request->validate(['known_words' => 'array|max:4', 'known_words.*' => 'string|max:100|distinct']);

        return $this->generate($word + $known, [$service, 'relatedWords'], 'related_words', 'tìm từ liên quan');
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
