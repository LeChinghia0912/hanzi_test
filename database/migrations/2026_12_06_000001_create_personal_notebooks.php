<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePersonalNotebooks extends Migration
{
    public function up()
    {
        Schema::create('personal_notebooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });
        Schema::create('personal_notebook_words', function (Blueprint $table) {
            $table->foreignId('saved_word_id')->primary()->constrained('saved_words')->onDelete('cascade');
            $table->foreignId('personal_notebook_id')->constrained()->onDelete('cascade');
        });

        DB::transaction(function () {
            DB::table('saved_words')->select('user_id')->distinct()->chunkById(200, function ($owners) {
                foreach ($owners as $owner) {
                    $notebookId = DB::table('personal_notebooks')->insertGetId([
                        'user_id' => $owner->user_id, 'name' => 'Từ đã lưu',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('personal_notebook_words')->insertUsing(
                        ['saved_word_id', 'personal_notebook_id'],
                        DB::table('saved_words')->where('user_id', $owner->user_id)->select('id')->selectRaw('?', [$notebookId])
                    );
                }
            }, 'user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('personal_notebook_words');
        Schema::dropIfExists('personal_notebooks');
    }
}
