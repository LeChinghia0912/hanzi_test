<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notebook;
use App\Models\Word;
use App\Models\Meaning;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportHanziiNotebookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hanzii:import-notebook {source : Đường dẫn file JSON hoặc URL API của sổ tay Hanzii} {--title= : Tên sổ tay tùy chỉnh} {--slug= : Slug tùy chỉnh} {--level= : Cấp độ HSK}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cào hoặc nhập dữ liệu Sổ tay / Bài học HSK từ Hanzii vào CSDL';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $source = $this->argument('source');

        $this->info("Đang đọc dữ liệu từ: {$source}...");

        $json = null;
        if (filter_var($source, FILTER_VALIDATE_URL)) {
            $res = Http::timeout(20)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'Accept' => 'application/json, text/plain, */*',
            ])->get($source);

            if (!$res->successful()) {
                $this->error("Không thể tải API từ URL. HTTP: " . $res->status());
                return 1;
            }
            $json = $res->json();
        } elseif (file_exists($source)) {
            $json = json_decode(file_get_contents($source), true);
        } else {
            $this->error("Nguồn không hợp lệ (không phải URL và file không tồn tại).");
            return 1;
        }

        if (empty($json) || !is_array($json)) {
            $this->error("Dữ liệu JSON rỗng hoặc không đúng định dạng.");
            return 1;
        }

        // Tự động phân tích cấu trúc JSON của Hanzii
        // Có thể là: { title, slug, words: [...] } hoặc mảng trực tiếp [ ... ] hoặc { result: [...] }
        $title = $this->option('title') ?: ($json['title'] ?? $json['name'] ?? 'Sổ tay HSK Hanzii');
        $slug = $this->option('slug') ?: ($json['slug'] ?? Str::slug($title));
        $level = $this->option('level') ?: ($json['level'] ?? null);

        $rawWords = $json['words'] ?? $json['result'] ?? $json['data'] ?? (isset($json[0]) ? $json : []);

        $this->info("Tìm thấy " . count($rawWords) . " từ trong sổ tay [{$title}].");

        // Tạo hoặc cập nhật Notebook
        $notebook = Notebook::updateOrCreate(
            ['slug' => $slug],
            [
                'title' => $title,
                'type' => 'hsk',
                'level' => $level ? (int)$level : null,
                'description' => "Được đồng bộ tự động từ Hanzii Notebook ({$title})",
                'source' => 'hanzii',
                'is_public' => true,
            ]
        );

        $bar = $this->output->createProgressBar(count($rawWords));
        $bar->start();

        $saved = 0;
        foreach ($rawWords as $index => $item) {
            // Nhận diện linh hoạt trường từ Hanzii
            $hanzi = trim($item['word'] ?? $item['hanzi'] ?? $item['simplified'] ?? $item['s'] ?? '');
            if (empty($hanzi)) {
                $bar->advance();
                continue;
            }

            $pinyin = trim($item['pinyin'] ?? $item['p'] ?? '');
            $meaning = trim($item['meaning'] ?? $item['definition'] ?? $item['vi'] ?? '');
            $hsk = isset($item['hsk']) ? (int)$item['hsk'] : ($level ? (int)$level : null);

            // 1. Lưu/Cập nhật Word
            $wordModel = Word::updateOrCreate(
                ['simplified' => $hanzi],
                array_filter([
                    'pinyin' => $pinyin,
                    'pinyin_clean' => preg_replace('/[^a-zA-Z0-9]/', '', $pinyin),
                    'hsk_level' => $hsk,
                    'audio_url' => "/api/v1/tts?word=" . urlencode($hanzi) . "&lang=zh",
                    'source' => 'hanzii',
                ])
            );

            // 2. Lưu/Cập nhật Meaning nếu có
            if (!empty($meaning)) {
                Meaning::updateOrCreate(
                    [
                        'word_id' => $wordModel->id,
                        'definition_vi' => $meaning,
                    ],
                    [
                        'source' => 'hanzii',
                        'order_num' => 1,
                    ]
                );
            }

            // 3. Gắn từ vào Notebook này
            $notebook->attachWord($wordModel->id, $index + 1, $pinyin, $meaning);

            $saved++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Đã lưu thành công {$saved} từ vào Sổ tay [{$notebook->title}] (Slug: {$notebook->slug})!");

        return 0;
    }
}
