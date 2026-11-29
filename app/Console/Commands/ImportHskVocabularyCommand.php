<?php

namespace App\Console\Commands;

use App\Models\Meaning;
use App\Models\Notebook;
use App\Models\PartOfSpeech;
use App\Models\Word;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ImportHskVocabularyCommand extends Command
{
    protected $signature = 'hsk:import {file : Local JSON file} {--dry-run : Validate without saving}';
    protected $description = 'Import an HSK collection with pinyin, meanings and parts of speech';

    public function handle()
    {
        $path = $this->argument('file');
        if (!is_file($path)) {
            $this->error('JSON file not found.');
            return 1;
        }
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        Validator::make($data, [
            'title' => 'required|string|max:255', 'slug' => 'required|string|max:255',
            'level' => 'required|integer|between:1,6', 'words' => 'required|array|min:1',
            'words.*.word' => 'required|string|max:100|distinct',
            'words.*.pinyin' => 'required|string|max:150', 'words.*.meaning' => 'required|string',
            'words.*.parts_of_speech' => 'required|array|min:1',
            'words.*.parts_of_speech.*' => 'required|string|max:100',
        ])->validate();
        $existing = Word::whereIn('simplified', array_column($data['words'], 'word'))->get();
        $this->info(count($data['words']) . ' words; ' . $existing->count() . ' already exist.');
        if ($this->option('dry-run')) {
            return 0;
        }
        $previousNotebook = Notebook::where('slug', $data['slug'])->first();
        $backup = [
            'words' => $existing->toArray(),
            'meanings' => Meaning::whereIn('word_id', $existing->pluck('id'))->get()->toArray(),
            'parts_of_speech' => PartOfSpeech::all()->toArray(),
            'word_types' => DB::table('part_of_speech_word')->whereIn('word_id', $existing->pluck('id'))->get()->toArray(),
            'notebook' => $previousNotebook ? $previousNotebook->toArray() : null,
            'links' => $previousNotebook ? DB::table('notebook_words')->where('notebook_id', $previousNotebook->id)->get()->toArray() : [],
        ];
        $backupPath = storage_path('hsk-import-before-' . now()->format('Ymd-His-u') . '.json');
        if (file_put_contents($backupPath, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false) {
            throw new \RuntimeException('Cannot save import backup.');
        }
        $notebook = DB::transaction(function () use ($data) {
            $notebook = Notebook::updateOrCreate(['slug' => $data['slug']], [
                'title' => $data['title'], 'type' => 'hsk', 'level' => $data['level'],
                'description' => $data['description'] ?? $data['title'],
                'source' => 'user_import', 'is_public' => true,
            ]);
            $links = [];
            foreach ($data['words'] as $index => $item) {
                $word = Word::firstOrNew(['simplified' => $item['word']]);
                if (!$word->exists) $word->source = 'user_import';
                if (!$word->pinyin) {
                    $word->pinyin = $item['pinyin'];
                    $word->pinyin_clean = Str::ascii($item['pinyin']);
                }
                // A shared word may occur in several notebooks; retain its earliest level.
                $word->hsk_level = min($word->hsk_level ?: $data['level'], $data['level']);
                $word->save();
                $ids = [];
                foreach (array_unique($item['parts_of_speech']) as $name) {
                    $ids[] = PartOfSpeech::firstOrCreate(['name' => $name])->id;
                }
                $word->partsOfSpeech()->syncWithoutDetaching($ids);
                Meaning::firstOrCreate(['word_id' => $word->id, 'definition_vi' => $item['meaning']], [
                    'pos' => implode(' / ', $item['parts_of_speech']), 'source' => 'user_import',
                    'order_num' => ((int) $word->meanings()->max('order_num')) + 1,
                ]);
                $links[$word->id] = ['order_num' => $index + 1, 'custom_pinyin' => $item['pinyin'], 'custom_meaning' => $item['meaning']];
            }
            $notebook->words()->syncWithoutDetaching($links);
            $notebook->update(['total_words' => $notebook->words()->count()]);
            $saved = $notebook->words()->with('partsOfSpeech')->get()->keyBy('simplified');
            foreach ($data['words'] as $index => $item) {
                $word = $saved->get($item['word']);
                if (!$word || $word->pivot->custom_pinyin !== $item['pinyin'] ||
                    $word->pivot->custom_meaning !== $item['meaning'] ||
                    (int) $word->pivot->order_num !== $index + 1 ||
                    array_diff($item['parts_of_speech'], $word->partsOfSpeech->pluck('name')->all())) {
                    throw new \RuntimeException('Import verification failed: ' . $item['word']);
                }
            }
            return $notebook;
        });
        $this->info("Imported and verified {$notebook->total_words} words; notebook {$notebook->id}.");
        return 0;
    }
}
