<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVocabularyImportsTable extends Migration
{
    public function up()
    {
        Schema::create('vocabulary_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('filename');
            $table->string('title');
            $table->unsignedTinyInteger('level');
            $table->longText('payload');
            $table->text('result')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('vocabulary_imports');
    }
}
