<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWordPronunciationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('word_pronunciations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('word_id')
                ->constrained('words')
                ->onDelete('cascade');

            $table->string('ipa', 100)->nullable()->comment('Ký âm quốc tế IPA');
            $table->string('region', 50)->default('Mandarin')->index()->comment('Vùng / Phương ngữ: Mandarin, Cantonese, Hakka, Min-Nan...');
            $table->string('audio_url', 255)->nullable()->comment('URL file phát âm tương ứng');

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
        Schema::dropIfExists('word_pronunciations');
    }
}
