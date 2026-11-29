<?php

namespace Tests\Feature;

use App\Models\Notebook;
use App\Models\Word;
use App\Services\HskVocabularyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Hsk1ImportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hsk1_words_types_and_learning_pages_match_import()
    {
        $items = json_decode(file_get_contents(storage_path('hsk1-hsk30-tu-vung.json')), true)['words'];
        $expected = array_map(function ($item) {
            return array_intersect_key($item, array_flip(['word', 'pinyin', 'meaning']));
        }, $items);
        $this->assertCount(300, $expected);
        $this->assertSame($expected, app(HskVocabularyService::class)->words(1));
        $stored = Word::whereIn('simplified', array_column($items, 'word'))->with('partsOfSpeech')->get()->keyBy('simplified');
        foreach ($items as $item) {
            $this->assertEmpty(array_diff($item['parts_of_speech'], $stored[$item['word']]->partsOfSpeech->pluck('name')->all()));
        }
        $this->get('/hsk/1')->assertOk()->assertViewHas('words', $expected)->assertSee('hsk-type-filter');
        $this->actingAs(\App\Models\User::factory()->create());
        $this->get('/practice?level=1')->assertOk()->assertViewHas('words', $expected);
        $this->get('/flashcards?source=hsk&level=1')->assertOk()->assertViewHas('decks', function ($decks) {
            return count($decks['hsk1']) === 300 && count($decks['hsk2']) === 200;
        });
    }

    public function test_reimport_is_idempotent_and_preserves_hsk2()
    {
        $tables = ['words', 'meanings', 'parts_of_speech', 'part_of_speech_word', 'notebooks', 'notebook_words'];
        $counts = [];
        foreach ($tables as $table) $counts[$table] = DB::table($table)->count();
        $hsk2 = app(HskVocabularyService::class)->words(2);
        $this->artisan('hsk:import', ['file' => storage_path('hsk1-hsk30-tu-vung.json')])->assertExitCode(0);
        foreach ($tables as $table) $this->assertSame($counts[$table], DB::table($table)->count(), $table);
        $this->assertSame($hsk2, app(HskVocabularyService::class)->words(2));
        $this->assertSame(300, Notebook::where('slug', 'hsk1-hsk30-300-tu')->firstOrFail()->words()->count());
    }
}
