<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePersonalLearningTables extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
        Schema::create('saved_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('word', 100);
            $table->string('pinyin', 255)->default('');
            $table->text('definition')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'word']);
        });
        Schema::create('learning_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('word', 100);
            $table->unsignedTinyInteger('level')->default(0);
            $table->boolean('remembered');
            $table->timestamps();
            $table->unique(['user_id', 'word', 'level']);
        });
        Schema::create('practice_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->uuid('attempt_id');
            $table->unsignedTinyInteger('level');
            $table->unsignedInteger('total');
            $table->unsignedInteger('correct');
            $table->timestamps();
            $table->unique(['user_id', 'attempt_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('practice_results');
        Schema::dropIfExists('learning_progress');
        Schema::dropIfExists('saved_words');
        Schema::table('users', function (Blueprint $table) { $table->dropColumn('is_admin'); });
    }
}
