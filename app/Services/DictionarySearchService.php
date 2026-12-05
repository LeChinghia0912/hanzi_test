<?php

namespace App\Services;

use App\Models\Word;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DictionarySearchService
{
    public function query(string $text): Builder
    {
        $text = trim($text);
        $escaped = $this->escapeLike($text);
        return Word::query()->where(function ($query) use ($escaped) {
            $query->whereRaw("simplified LIKE ? ESCAPE '!'", ['%' . $escaped . '%'])
                ->orWhereRaw("traditional LIKE ? ESCAPE '!'", ['%' . $escaped . '%']);
        })->orderByRaw("CASE WHEN simplified = ? OR traditional = ? THEN 0
            WHEN simplified LIKE ? ESCAPE '!' OR traditional LIKE ? ESCAPE '!' THEN 1 ELSE 2 END",
            [$text, $text, $escaped . '%', $escaped . '%'])
            ->orderByRaw('CHAR_LENGTH(simplified)')->orderBy('simplified')->orderBy('id');
    }

    public function vietnameseQuery(string $text): Builder
    {
        $pattern = '%'.$this->escapeLike($text).'%';

        return Word::query()->whereHas('meanings', function (Builder $query) use ($pattern) {
            $query->whereRaw("definition_vi LIKE ? ESCAPE '!'", [$pattern]);
        })->withExists(['meanings as exact_meaning' => function (Builder $query) use ($text) {
            $query->where('definition_vi', $text);
        }])->orderByDesc('exact_meaning')->orderByRaw('CHAR_LENGTH(simplified)')->orderBy('simplified')->orderBy('id');
    }

    public function relatedMeanings(Word $word, Collection $excluded): Collection
    {
        $definitions = $word->meanings->pluck('definition_vi')->filter()->flatMap(function ($definition) {
            return preg_split('~\s*[/;]\s*~u', $definition, -1, PREG_SPLIT_NO_EMPTY);
        })->map(fn ($definition) => trim($definition))->filter(fn ($definition) => mb_strlen($definition) >= 4)->unique()->take(12);

        if ($definitions->isEmpty()) {
            return collect();
        }

        return Word::query()->where('id', '<>', $word->id)->whereNotIn('simplified', $excluded)
            ->whereHas('meanings', fn (Builder $query) => $query->whereIn('definition_vi', $definitions))
            ->with('meanings')->orderBy('frequency_rank')->orderBy('id')->limit(8)->get();
    }

    private function escapeLike(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }
}
