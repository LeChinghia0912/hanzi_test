<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Word;
use App\Models\Meaning;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class EnrichWordsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dict:enrich {file : Đường dẫn file JSON chứa danh sách từ vựng cần làm giàu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tự động bồi đắp Pinyin, Hán Việt, Cấp độ HSK và Nghĩa tiếng Việt cho danh sách từ vựng';

    private const DICT_DATA_URL = 'https://raw.githubusercontent.com/phucbm/xue-hanzi/main/public/data/dictionary.json';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $filePath = $this->argument('file');
        if (!file_exists($filePath)) {
            $this->error("Không tìm thấy file: {$filePath}");
            return 1;
        }

        $content = file_get_contents($filePath);
        $userJson = json_decode($content, true);
        $wordList = isset($userJson['words']) ? $userJson['words'] : $userJson;

        if (empty($wordList) || !is_array($wordList)) {
            $this->error("File không chứa danh sách từ hợp lệ.");
            return 1;
        }

        $this->info("Đang tải bộ từ điển chuẩn hóa Hán Ngữ & HSK...");
        $response = Http::timeout(30)->get(self::DICT_DATA_URL);
        if (!$response->successful()) {
            $this->error("Không thể tải cơ sở dữ liệu đối chiếu từ điển.");
            return 1;
        }

        $dict = $response->json();
        $lookup = [];
        foreach ($dict as $item) {
            $lookup[$item['s']] = $item;
        }

        $this->info("Bắt đầu xử lý bồi đắp và nạp vào CSDL...");
        $bar = $this->output->createProgressBar(count($wordList));
        $bar->start();

        $savedCount = 0;
        foreach ($wordList as $item) {
            $char = trim($item['word'] ?? $item['hanzi'] ?? '');
            if (empty($char)) {
                $bar->advance();
                continue;
            }

            if (isset($lookup[$char])) {
                $ref = $lookup[$char];
                $pinyin = $ref['p'] ?? '';
                $pinyinClean = $ref['sp'] ?? preg_replace('/[^a-zA-Z0-9]/', '', $pinyin);
                $sinoVi = !empty($ref['sv']) ? $ref['sv'] : null;
                $hsk = isset($ref['hsk']) ? (int)$ref['hsk'] : null;
                $meaningVi = !empty($ref['vi']) ? $ref['vi'] : ($item['meaning'] ?? 'Từ vựng tiếng Trung');

                $wordModel = Word::updateOrCreate(
                    ['simplified' => $char],
                    [
                        'traditional' => $ref['t'] ?? null,
                        'pinyin' => $pinyin,
                        'pinyin_clean' => $pinyinClean,
                        'sino_vietnamese' => $sinoVi,
                        'hsk_level' => $hsk,
                        'source' => 'enriched_dict',
                        'audio_url' => "/api/v1/tts?word=" . urlencode($char) . "&lang=zh",
                        'is_verified' => true,
                    ]
                );

                if (!empty($meaningVi)) {
                    Meaning::updateOrCreate(
                        [
                            'word_id' => $wordModel->id,
                            'definition_vi' => $meaningVi,
                        ],
                        [
                            'order_num' => 1,
                            'source' => 'enriched_dict',
                        ]
                    );
                }

                $savedCount++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Hoàn tất! Đã bồi đắp và nạp thành công {$savedCount} từ vựng vào CSDL với đầy đủ Pinyin, Hán Việt, Cấp độ HSK và Nghĩa tiếng Việt!");

        return 0;
    }
}
