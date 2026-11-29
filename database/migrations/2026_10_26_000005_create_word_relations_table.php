<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWordRelationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('word_relations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('word_id')
                ->constrained('words')
                ->onDelete('cascade');

            $table->string('related_word', 100)->index()->comment('Chữ Hán từ liên quan');
            $table->string('relation_type', 50)->default('related')->index()->comment('Loại quan hệ: synonym, antonym, compound, derivative, related');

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
        Schema::dropIfExists('word_relations');
    }
}
