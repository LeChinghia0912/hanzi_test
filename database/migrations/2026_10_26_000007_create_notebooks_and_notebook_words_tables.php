<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotebooksAndNotebookWordsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Bảng danh mục / sổ tay / bài học HSK
        Schema::create('notebooks', function (Blueprint $table) {
            $table->id();
            
            $table->string('title', 255)->comment('Tên sổ tay / bài học (vd: HSK 1, HSK 7-9)');
            $table->string('slug', 255)->unique()->index()->comment('Đường dẫn slug (vd: hsk-1, hsk-7)');
            $table->string('type', 50)->default('hsk')->index()->comment('Phân loại: hsk, memrise, topic, custom');
            $table->unsignedTinyInteger('level')->nullable()->index()->comment('Cấp độ tương ứng (1-9)');
            
            $table->text('description')->nullable()->comment('Mô tả sổ tay / bài học');
            $table->string('thumbnail', 255)->nullable()->comment('Ảnh đại diện bài học / sổ tay');
            $table->unsignedInteger('total_words')->default(0)->comment('Tổng số từ vựng trong sổ tay');
            $table->string('source', 50)->default('hanzii')->index()->comment('Nguồn dữ liệu: hanzii, memrise, local');
            $table->boolean('is_public')->default(true)->index()->comment('Công khai cho người dùng học');

            $table->timestamps();
        });

        // 2. Bảng trung gian liên kết Nhiều - Nhiều giữa Notebooks và Words
        Schema::create('notebook_words', function (Blueprint $table) {
            $table->id();

            $table->foreignId('notebook_id')
                ->constrained('notebooks')
                ->onDelete('cascade');

            $table->foreignId('word_id')
                ->constrained('words')
                ->onDelete('cascade');

            $table->unsignedInteger('order_num')->default(1)->comment('Thứ tự từ trong bài học');
            $table->string('custom_pinyin', 150)->nullable()->comment('Pinyin riêng theo ngữ cảnh bài học (nếu có)');
            $table->text('custom_meaning')->nullable()->comment('Nghĩa riêng theo ngữ cảnh bài học (nếu có)');

            $table->unique(['notebook_id', 'word_id'], 'notebook_word_unique');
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
        Schema::dropIfExists('notebook_words');
        Schema::dropIfExists('notebooks');
    }
}
