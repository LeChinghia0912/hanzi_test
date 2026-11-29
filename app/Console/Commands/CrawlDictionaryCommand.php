<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DictionaryCrawlerService;
use App\Models\CrawlQueue;
use App\Models\Word;

class CrawlDictionaryCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dict:crawl {word? : Từ vựng cần cào (nếu bỏ trống sẽ lấy từ hàng đợi)} {--limit=10 : Số lượng từ cào từ hàng đợi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cào từ điển tiếng Trung từ API/Web và lưu vào cơ sở dữ liệu nội bộ';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(DictionaryCrawlerService $crawler)
    {
        $targetWord = $this->argument('word');

        if (!empty($targetWord)) {
            $this->info("Đang cào từ: [{$targetWord}]...");
            $word = $crawler->crawlAndSave($targetWord);
            if ($word) {
                $this->info("✓ Đã cào và lưu thành công từ: [{$word->simplified}] (ID: {$word->id})");
                $this->line("  - Nghĩa: " . $word->meanings()->count() . " tầng nghĩa");
                $this->line("  - Phát âm: " . $word->pronunciations()->count() . " phiên âm");
                $this->line("  - Từ liên quan: " . $word->relations()->count() . " từ đã đẩy vào hàng đợi");
            } else {
                $this->error("✕ Không thể cào từ: [{$targetWord}]");
            }
            return 0;
        }

        // Lấy từ hàng đợi
        $limit = (int)$this->option('limit');
        $queueItems = CrawlQueue::where('status', 'pending')
            ->orderBy('priority', 'desc')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        if ($queueItems->isEmpty()) {
            $this->warn("Hàng đợi cào hiện đang trống. Hãy truyền từ cần cào: php artisan dict:crawl <từ>");
            return 0;
        }

        $this->info("Bắt đầu xử lý {$queueItems->count()} từ trong hàng đợi...");
        $bar = $this->output->createProgressBar($queueItems->count());
        $bar->start();

        $success = 0;
        foreach ($queueItems as $item) {
            $item->update(['status' => 'processing', 'attempts' => $item->attempts + 1]);
            $res = $crawler->crawlAndSave($item->word);
            if ($res) {
                $success++;
            }
            $bar->advance();
            usleep(250000); // 250ms nghỉ giữa các request để bảo vệ API và chống chặn rate-limit
        }

        $bar->finish();
        $this->newLine();
        $this->info("Hoàn tất! Đã lưu thành công {$success}/{$queueItems->count()} từ.");

        return 0;
    }
}
