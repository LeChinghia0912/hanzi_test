<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PersistDictionaryLookupContent extends Migration
{
    public function up()
    {
        Schema::table('words', function (Blueprint $table) {
            $table->json('dictionary_explanation')->nullable();
            $table->json('related_suggestions')->nullable();
        });

        Schema::table('examples', function (Blueprint $table) {
            $table->string('source', 50)->nullable();
            $table->char('sentence_hash', 64)->nullable();
            $table->unique(['word_id', 'sentence_hash']);
        });

        Schema::create('dictionary_search_terms', function (Blueprint $table) {
            $table->foreignId('word_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 5);
            $table->char('term_hash', 64);
            $table->unsignedTinyInteger('position');
            $table->unique(['direction', 'term_hash', 'word_id'], 'dictionary_term_word_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('dictionary_search_terms');

        Schema::table('examples', function (Blueprint $table) {
            $table->dropUnique(['word_id', 'sentence_hash']);
            $table->dropColumn(['source', 'sentence_hash']);
        });

        Schema::table('words', function (Blueprint $table) {
            $table->dropColumn(['dictionary_explanation', 'related_suggestions']);
        });
    }
}
