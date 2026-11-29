<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrawlQueueAndPayloadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Hàng đợi cào dữ liệu
        Schema::create('crawl_queue', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->unique()->comment('Từ khóa chữ Hán cần cào');
            $table->tinyInteger('priority')->default(0)->index()->comment('Độ ưu tiên: 10 = User search, 0 = Auto queue');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending')->index();
            $table->unsignedTinyInteger('attempts')->default(0)->comment('Số lần đã thử');
            $table->text('last_error')->nullable()->comment('Log lỗi lần gần nhất');
            $table->string('source_target', 50)->default('all')->comment('Nguồn đích muốn cào: all, wiktionary, etc.');
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // 2. Lưu trữ JSON payload thô
        Schema::create('crawl_raw_payloads', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->index();
            $table->string('source', 50)->index();
            $table->longText('payload')->comment('JSON payload thô nhận về');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('crawl_raw_payloads');
        Schema::dropIfExists('crawl_queue');
    }
}
