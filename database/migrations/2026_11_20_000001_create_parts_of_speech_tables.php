<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePartsOfSpeechTables extends Migration
{
    public function up()
    {
        Schema::create('parts_of_speech', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('part_of_speech_word', function (Blueprint $table) {
            $table->foreignId('part_of_speech_id')->constrained('parts_of_speech')->onDelete('cascade');
            $table->foreignId('word_id')->constrained('words')->onDelete('cascade');
            $table->primary(['part_of_speech_id', 'word_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('part_of_speech_word');
        Schema::dropIfExists('parts_of_speech');
    }
}
