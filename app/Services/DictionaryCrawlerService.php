<?php

namespace App\Services;

use App\Models\Word;
use App\Models\Meaning;
use App\Models\Example;
use App\Models\WordPronunciation;
use App\Models\WordRelation;
use App\Models\CrawlQueue;
use App\Models\CrawlRawPayload;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DictionaryCrawlerService
{
    private const API_BASE = 'https://dict.minhqnd.com/api/v1';

    /**
     * Cào 1 từ và lưu vào CSDL
     *
     * @param string $word
     * @param bool $enqueueRelations Có tự động đưa các từ liên quan vào hàng đợi cào không
     * @return Word|null
     */
    public function crawlAndSave(string $word, bool $enqueueRelations = true): ?Word
    {
        $cleanWord = trim($word);
        if (empty($cleanWord)) {
            return null;
        }

        try {
            // 1. Gọi API tra cứu
            $response = Http::acceptJson()
                ->timeout(12)
                ->get(self::API_BASE . '/lookup', [
                    'word' => $cleanWord,
                    'lang' => 'zh',
                    'def_lang' => 'vi',
                ]);

            if ($response->status() === 404 || !$response->successful()) {
                CrawlQueue::where('word', $cleanWord)->update([
                    'status' => 'failed',
                    'last_error' => 'API HTTP ' . $response->status(),
                ]);
                return null;
            }

            $data = $response->json();
            if (empty($data['exists'])) {
                CrawlQueue::where('word', $cleanWord)->update([
                    'status' => 'failed',
                    'last_error' => 'Từ không tồn tại trong nguồn cào',
                ]);
                return null;
            }

            // 2. Lưu trữ Raw Payload
            CrawlRawPayload::storePayload($cleanWord, 'minhqnd_wiktionary', $data);

            // 3. Thực hiện lưu vào database trong 1 Transaction
            return DB::transaction(function () use ($cleanWord, $data, $enqueueRelations) {
                // Tạo hoặc cập nhật Word
                $wordModel = Word::updateOrCreate(
                    ['simplified' => $cleanWord],
                    [
                        'source' => 'wiktionary',
                        'audio_url' => "/api/v1/tts?word=" . urlencode($cleanWord) . "&lang=zh",
                    ]
                );

                // Xóa dữ liệu cũ nếu đang crawl lại để cập nhật mới
                $wordModel->meanings()->delete();
                $wordModel->pronunciations()->delete();
                $wordModel->relations()->delete();
                $wordModel->examples()->delete();

                foreach ($data['results'] as $result) {
                    // Lưu các tầng nghĩa (Meanings) và Ví dụ (Examples)
                    if (!empty($result['meanings'])) {
                        foreach ($result['meanings'] as $idx => $m) {
                            $meaning = Meaning::create([
                                'word_id' => $wordModel->id,
                                'pos' => $m['pos'] ?? null,
                                'definition_vi' => $m['definition'] ?? '',
                                'order_num' => $idx + 1,
                                'source' => $m['source'] ?? 'Wiktionary',
                            ]);

                            // Nếu có ví dụ đi kèm nghĩa
                            if (!empty($m['example'])) {
                                Example::create([
                                    'word_id' => $wordModel->id,
                                    'meaning_id' => $meaning->id,
                                    'sentence_cn' => $m['example'],
                                    'sentence_vi' => $m['definition'] ?? '',
                                    'audio_url' => "/api/v1/tts?word=" . urlencode($m['example']) . "&lang=zh",
                                ]);
                            }
                        }
                    }

                    // Lưu các phát âm IPA & Phương ngữ
                    if (!empty($result['pronunciations'])) {
                        foreach ($result['pronunciations'] as $p) {
                            WordPronunciation::create([
                                'word_id' => $wordModel->id,
                                'ipa' => $p['ipa'] ?? null,
                                'region' => $p['region'] ?? 'Mandarin',
                            ]);
                        }
                    }

                    // Lưu từ liên quan & Đẩy vào hàng đợi cào
                    if (!empty($result['relations'])) {
                        foreach ($result['relations'] as $rel) {
                            $relatedWord = trim($rel['related_word'] ?? '');
                            if (!empty($relatedWord)) {
                                WordRelation::create([
                                    'word_id' => $wordModel->id,
                                    'related_word' => $relatedWord,
                                    'relation_type' => $rel['relation_type'] ?? 'related',
                                ]);

                                if ($enqueueRelations) {
                                    CrawlQueue::enqueue($relatedWord, 1, 'all');
                                }
                            }
                        }
                    }
                }

                // Cập nhật trạng thái Queue nếu có
                CrawlQueue::where('word', $cleanWord)->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                return $wordModel;
            });

        } catch (\Exception $e) {
            Log::error("Lỗi khi cào từ {$cleanWord}: " . $e->getMessage());
            CrawlQueue::where('word', $cleanWord)->update([
                'status' => 'failed',
                'last_error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
