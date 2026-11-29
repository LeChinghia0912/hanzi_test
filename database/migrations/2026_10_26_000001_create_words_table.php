<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('words', function (Blueprint $table) {
            $table->id();
            
            // Chữ Hán giản thể & phồn thể
            $table->string('simplified', 100)->unique()->comment('Chữ Hán giản thể');
            $table->string('traditional', 100)->nullable()->index()->comment('Chữ Hán phồn thể');

            // Phiên âm
            $table->string('pinyin', 150)->nullable()->index()->comment('Pinyin chuẩn có dấu thanh');
            $table->string('pinyin_clean', 150)->nullable()->index()->comment('Pinyin không dấu/số phục vụ tìm kiếm');
            $table->string('sino_vietnamese', 150)->nullable()->index()->comment('Âm Hán Việt');

            // Phân loại & cấu trúc chữ
            $table->string('radical', 20)->nullable()->index()->comment('Bộ thủ');
            $table->unsignedTinyInteger('stroke_count')->nullable()->index()->comment('Số nét viết');
            $table->unsignedTinyInteger('hsk_level')->nullable()->index()->comment('Cấp độ HSK (1-6 hoặc 1-9)');
            $table->unsignedInteger('frequency_rank')->nullable()->index()->comment('Độ phổ biến (rank)');

            // Media & trạng thái
            $table->string('audio_url', 255)->nullable()->comment('URL file phát âm audio MP3');
            $table->string('source', 50)->default('local')->index()->comment('Nguồn dữ liệu: wiktionary, ccedict, hsk, crawler');
            $table->boolean('is_verified')->default(false)->index()->comment('Đã kiểm tra/chuẩn hóa');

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
        Schema::dropIfExists('words');
    }
}
