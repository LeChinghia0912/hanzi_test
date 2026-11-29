<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Word;
use App\Models\Meaning;

class ImportMemriseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'memrise:import {file : Đường dẫn file JSON hoặc CSV chứa từ vựng Memrise}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nhập danh sách từ vựng xuất từ Memrise vào CSDL';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $filePath = $this->argument('file');
        if (!file_exists($filePath)) {
            $this->error("Không tìm thấy file tại đường dẫn: {$filePath}");
            return 1;
        }

        $content = file_get_contents($filePath);
        $data = json_decode($content, true);

        if (!$data || !is_array($data)) {
            $this->error("Định dạng file không hợp lệ (cần file JSON)");
            return 1;
        }

        // Hỗ trợ cả mảng trực tiếp hoặc { words: [...] }
        $list = isset($data['words']) ? $data['words'] : $data;

        $this->info("Bắt đầu nhập " . count($list) . " từ vựng từ Memrise...");
        $bar = $this->output->createProgressBar(count($list));
        $bar->start();

        $imported = 0;
        foreach ($list as $item) {
            $hanzi = trim($item['word'] ?? $item['hanzi'] ?? '');
            if (empty($hanzi)) {
                $bar->advance();
                continue;
            }

            $pinyin = trim($item['pinyin'] ?? '');
            $meaning = trim($item['meaning'] ?? $item['definition'] ?? '');
            $audioUrl = $item['audio_url'] ?? null;
            $hsk = isset($item['hsk_level']) ? (int)$item['hsk_level'] : null;

            $word = Word::updateOrCreate(
                ['simplified' => $hanzi],
                array_filter([
                    'pinyin' => $pinyin,
                    'pinyin_clean' => preg_replace('/[^a-zA-Z0-9]/', '', $pinyin),
                    'hsk_level' => $hsk,
                    'audio_url' => $audioUrl ?: "/api/v1/tts?word=" . urlencode($hanzi) . "&lang=zh",
                    'source' => 'memrise',
                ])
            );

            if (!empty($meaning)) {
                Meaning::updateOrCreate(
                    [
                        'word_id' => $word->id,
                        'definition_vi' => $meaning,
                    ],
                    [
                        'source' => 'memrise',
                        'order_num' => 1,
                    ]
                );
            }

            $imported++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Đã nhập thành công {$imported} từ vựng từ Memrise vào cơ sở dữ liệu!");

        return 0;
    }
}
