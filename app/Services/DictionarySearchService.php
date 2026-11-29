<?php

namespace App\Services;

use App\Models\Word;
use Illuminate\Database\Eloquent\Builder;

class DictionarySearchService
{
    public function query(string $text): Builder
    {
        $text = trim($text);
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
        return Word::query()->where(function ($query) use ($escaped) {
            $query->whereRaw("simplified LIKE ? ESCAPE '!'", ['%' . $escaped . '%'])
                ->orWhereRaw("traditional LIKE ? ESCAPE '!'", ['%' . $escaped . '%']);
        })->orderByRaw("CASE WHEN simplified = ? OR traditional = ? THEN 0
            WHEN simplified LIKE ? ESCAPE '!' OR traditional LIKE ? ESCAPE '!' THEN 1 ELSE 2 END",
            [$text, $text, $escaped . '%', $escaped . '%'])
            ->orderByRaw('CHAR_LENGTH(simplified)')->orderBy('simplified')->orderBy('id');
    }
}
