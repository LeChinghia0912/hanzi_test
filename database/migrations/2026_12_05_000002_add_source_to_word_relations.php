<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceToWordRelations extends Migration
{
    public function up()
    {
        Schema::table('word_relations', function (Blueprint $table) {
            $table->string('source', 50)->nullable();
        });
    }

    public function down()
    {
        Schema::table('word_relations', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
}
