<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\DictionarySearchService;

class DictionaryController extends Controller
{
    /**
     * Base URL của API từ điển minhqnd/dictionary
     * @see https://dict.minhqnd.com
     */
    private const API_BASE = 'https://dict.minhqnd.com/api/v1';

    /**
     * Tra cứu từ — lookup API proxy
     * GET /api/v1/lookup?word=...&lang=...&def_lang=...
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function lookup(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:100',
            'lang' => 'nullable|string|max:10',
            'def_lang' => 'nullable|string|max:10',
        ]);

        $params = array_filter([
            'word' => $request->input('word'),
            'lang' => $request->input('lang', 'zh'),
            'def_lang' => $request->input('def_lang', 'vi'),
        ]);

        try {
            $response = $this->lookupRemote($params);
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'Dịch vụ từ điển tạm thời lỗi'], 502);
        }

        if ($response->status() === 404) {
            return response()->json($response->json(), 404);
        }

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Dịch vụ từ điển tạm thời lỗi',
                'error' => $response->json('error'),
            ], 502);
        }

        return response()->json($response->json());
    }

    private function lookupRemote(array $params): Response
    {
        try {
            return Http::acceptJson()->withOptions(['connect_timeout' => 2])->timeout(8)
                ->retry(2, 250, fn ($exception) => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 408)))
                ->get(self::API_BASE . '/lookup', $params);
        } catch (RequestException $exception) {
            return $exception->response;
        }
    }

    /**
     * Gợi ý từ — suggest API proxy
     * GET /api/v1/suggest?q=...&limit=...
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function suggest(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
            'limit' => 'nullable|integer|min:1|max:20',
        ]);

        $query = trim((string) $request->input('q', ''));
        if ($query === '') {
            return response()->json(['suggestions' => []]);
        }
        $suggestions = app(DictionarySearchService::class)->query($query)
            ->limit((int) $request->input('limit', 10))->pluck('simplified');
        if ($suggestions->isNotEmpty()) {
            return response()->json(['suggestions' => $suggestions->all()]);
        }

        $params = array_filter([
            'q' => $request->input('q'),
            'limit' => $request->input('limit', 10),
        ]);

        $response = Http::acceptJson()
            ->timeout(8)
            ->get(self::API_BASE . '/suggest', $params);

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Dịch vụ gợi ý tạm thời lỗi',
            ], 502);
        }

        return response()->json($response->json());
    }

    /**
     * Phát âm — TTS API proxy
     * GET /api/v1/tts?word=...&lang=...
     * Trả về audio/mpeg stream
     *
     * @param  Request  $request
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function tts(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:100',
            'lang' => 'nullable|string|max:10',
        ]);

        $params = array_filter([
            'word' => $request->input('word'),
            'lang' => $request->input('lang', 'zh'),
        ]);

        $response = Http::timeout(10)
            ->get(self::API_BASE . '/tts', $params);

        if (!$response->successful()) {
            return response()->json([
                'error' => 'Không thể tạo âm thanh',
            ], $response->status());
        }

        return response($response->body())
            ->header('Content-Type', 'audio/mpeg')
            ->header('Cache-Control', 'public, max-age=31536000, immutable');
    }

    /**
     * Trang giao diện tra từ điển
     * GET /dictionary
     */
    public function index(Request $request)
    {
        $request->validate([
            'word' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'direction' => 'nullable|in:zh-vi,vi-zh',
            'detail' => 'sometimes|boolean',
        ]);
        $word = trim((string) $request->input('word', ''));
        $direction = $request->input('direction') ?? (preg_match('/\p{Latin}/u', $word) && !preg_match('/\p{Han}/u', $word) ? 'vi-zh' : 'zh-vi');
        $data = null;
        $error = null;
        $matches = null;

        if ($direction === 'vi-zh') {
            if ($word !== '') {
                $matches = app(DictionarySearchService::class)->vietnameseQuery($word)
                    ->with(['meanings', 'partsOfSpeech'])->paginate(24)->withQueryString();
            }

            return view('pages.dictionary.index', compact('word', 'data', 'error', 'matches', 'direction'));
        }

        if (!empty($word)) {
            $word = trim($word);
            // 1. Kiểm tra CSDL nội bộ trước (Local-First)
            $localWord = \App\Models\Word::with(['meanings.examples', 'pronunciations', 'relations'])
                ->where('simplified', $word)
                ->orWhere('traditional', $word)
                ->first();

            $dictionary = app(DictionarySearchService::class);
            $search = $dictionary->query($word);
            if ($localWord) {
                $matches = $search->where('id', '<>', $localWord->id)->with('meanings')
                    ->forPage((int) $request->input('page', 1), 24)->limit(8)->get();
                $related = $matches;
                if ($related->count() + $localWord->relations->count() < 5) {
                    $related = $related->concat($dictionary->relatedMeanings($localWord, $related->pluck('simplified')));
                }
                $data = [
                    'exists' => true,
                    'word' => $localWord->simplified,
                    'related' => $related->take(8)->map(function ($word) {
                        return [
                            'hanzi' => $word->simplified,
                            'pinyin' => $word->pinyin,
                            'meaning_vi' => $word->meanings->pluck('definition_vi')->filter()->unique()->implode('; '),
                        ];
                    })->values()->all(),
                    'results' => [
                        [
                            'lang_code' => 'zh',
                            'lang_name' => 'Tiếng Trung Quốc',
                            'pinyin' => $localWord->pinyin,
                            'sino_vietnamese' => $localWord->sino_vietnamese,
                            'hsk_level' => $localWord->hsk_level,
                            'audio' => $localWord->audio_url ?: "/api/v1/tts?word=" . urlencode($localWord->simplified) . "&lang=zh",
                            'meanings' => $localWord->meanings->map(function ($m) {
                                return [
                                    'pos' => $m->pos,
                                    'definition' => $m->definition_vi,
                                    'example' => $m->examples->first()->sentence_cn ?? null,
                                ];
                            })->toArray(),
                            'pronunciations' => $localWord->pronunciations->map(function ($p) {
                                return [
                                    'ipa' => $p->ipa,
                                    'region' => $p->region,
                                ];
                            })->toArray(),
                            'relations' => $localWord->relations->map(function ($r) {
                                return [
                                    'related_word' => $r->related_word,
                                    'relation_type' => $r->relation_type,
                                ];
                            })->toArray(),
                        ]
                    ]
                ];
                return view('pages.dictionary.index', compact('word', 'data', 'error', 'matches', 'direction'));
            }

            if (! $request->boolean('detail')) {
                $matches = $search->with(['meanings', 'partsOfSpeech'])->paginate(24)->withQueryString();
                if ($matches->total() > 0) {
                    return view('pages.dictionary.index', compact('word', 'data', 'error', 'matches', 'direction'));
                }
            }

            // 2. Nếu local chưa có, gọi API ngoài
            try {
                $response = $this->lookupRemote([
                    'word' => $word,
                    'lang' => $request->query('lang', 'zh'),
                    'def_lang' => $request->query('def_lang', 'vi'),
                ]);

                if ($response->status() === 200) {
                    $data = $response->json();
                } elseif ($response->status() === 404) {
                    $data = [
                        'exists' => false,
                        'word' => $word,
                        'results' => []
                    ];
                } else {
                    $error = 'Dịch vụ từ điển tạm thời không phản hồi.';
                }
            } catch (\Exception $e) {
                $error = 'Dịch vụ từ điển tạm thời không phản hồi.';
            }
        }

        return view('pages.dictionary.index', compact('word', 'data', 'error', 'matches', 'direction'));
    }

    /**
     * Chi tiết từ vựng theo route /dictionary/{word}
     */
    public function show($word, Request $request)
    {
        $request->merge(['word' => $word, 'detail' => true]);
        return $this->index($request);
    }

    /**
     * Nhận danh sách từ vựng cào từ Memrise hoặc file ngoài và lưu vào CSDL
     * POST /api/v1/import-words
     */
    public function importBatch(Request $request)
    {
        $words = $request->input('words', []);
        if (empty($words) || !is_array($words)) {
            return response()->json(['error' => 'Danh sách từ không hợp lệ'], 422);
        }

        $imported = 0;
        foreach ($words as $item) {
            $hanzi = trim($item['word'] ?? $item['hanzi'] ?? '');
            if (empty($hanzi)) continue;

            $pinyin = trim($item['pinyin'] ?? '');
            $meaning = trim($item['meaning'] ?? $item['definition'] ?? '');
            $audioUrl = $item['audio_url'] ?? null;
            $hsk = isset($item['hsk_level']) ? (int)$item['hsk_level'] : null;

            $wordModel = \App\Models\Word::updateOrCreate(
                ['simplified' => $hanzi],
                array_filter([
                    'pinyin' => $pinyin,
                    'pinyin_clean' => preg_replace('/[^a-zA-Z0-9]/', '', $pinyin),
                    'hsk_level' => $hsk,
                    'audio_url' => $audioUrl ?: "/api/v1/tts?word=" . urlencode($hanzi) . "&lang=zh",
                    'source' => $item['source'] ?? 'memrise',
                ])
            );

            if (!empty($meaning)) {
                \App\Models\Meaning::updateOrCreate(
                    [
                        'word_id' => $wordModel->id,
                        'definition_vi' => $meaning,
                    ],
                    [
                        'source' => 'memrise',
                        'order_num' => 1,
                    ]
                );
            }

            $imported++;
        }

        return response()->json([
            'success' => true,
            'message' => "Đã nhập thành công {$imported} từ vựng vào cơ sở dữ liệu!",
            'imported_count' => $imported,
        ]);
    }
}
