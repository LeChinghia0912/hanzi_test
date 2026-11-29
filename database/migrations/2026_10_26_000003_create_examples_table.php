<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExamplesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('examples', function (Blueprint $table) {
            $table->id();

            $table->foreignId('word_id')
                ->constrained('words')
                ->onDelete('cascade');

            $table->foreignId('meaning_id')
                ->nullable()
                ->constrained('meanings')
                ->onDelete('set null');

            $table->text('sentence_cn')->comment('Câu ví dụ chữ Hán');
            $table->text('sentence_pinyin')->nullable()->comment('Pinyin câu ví dụ');
            $table->text('sentence_vi')->comment('Dịch nghĩa câu ví dụ tiếng Việt');
            $table->string('audio_url', 255)->nullable()->comment('URL âm thanh đọc câu ví dụ');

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
        Schema::dropIfExists('examples');
    }
}
