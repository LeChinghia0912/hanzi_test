<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePracticeWordProgressTable extends Migration
{
    public function up()
    {
        Schema::create('practice_word_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('word', 100);
            $table->timestamps();
            $table->unique(['user_id', 'level', 'word']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('practice_word_progress');
    }
}
