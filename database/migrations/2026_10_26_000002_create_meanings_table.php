<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMeaningsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('meanings', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('word_id')
                ->constrained('words')
                ->onDelete('cascade');

            $table->string('pos', 50)->nullable()->index()->comment('Từ loại: Danh từ, Động từ, Tính từ...');
            $table->text('definition_vi')->comment('Giải nghĩa tiếng Việt');
            $table->text('definition_en')->nullable()->comment('Giải nghĩa tiếng Anh dự phòng');
            $table->unsignedTinyInteger('order_num')->default(1)->comment('Thứ tự hiển thị');
            $table->string('source', 50)->nullable()->comment('Nguồn nghĩa: wiktionary, ccedict...');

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
        Schema::dropIfExists('meanings');
    }
}
