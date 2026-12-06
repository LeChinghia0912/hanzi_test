<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PersonalNotebook extends Model
{
    protected $fillable = ['name', 'description'];

    public function wordLinks()
    {
        return $this->hasMany(PersonalNotebookWord::class);
    }

    public static function savedWordsFor($userId)
    {
        return DB::table('saved_words')
            ->leftJoin('personal_notebook_words', 'personal_notebook_words.saved_word_id', '=', 'saved_words.id')
            ->where('saved_words.user_id', $userId)
            ->orderByDesc('saved_words.id')
            ->get(['word', 'pinyin', 'definition', 'saved_words.created_at as savedAt', 'personal_notebook_id as notebook_id']);
    }
}
