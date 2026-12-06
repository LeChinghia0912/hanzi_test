<?php

namespace Tests\Feature;

use App\Services\HskVocabularyService;
use Tests\TestCase;

class HskVocabularyTest extends TestCase
{
    use \Illuminate\Foundation\Testing\DatabaseTransactions;
    public function test_imported_hsk2_is_available_in_all_learning_views()
    {
        $expected = json_decode(file_get_contents(storage_path('hsk2-tu-vung.json')), true)['words'];
        $words = app(HskVocabularyService::class)->words(2);
        $this->assertCount(200, $words);
        $this->assertSame($expected, $words);

        $this->get('/hsk')->assertOk()->assertViewHas('catalog', function ($catalog) {
            return $catalog[2]['count'] === 200;
        });
        $this->get('/hsk/2')->assertOk()->assertViewHas('words', $expected)
            ->assertSee('hsk-word-search')->assertSee('/practice?level=2', false);

        $this->actingAs(\App\Models\User::factory()->create());
        $this->get('/flashcards?source=hsk&level=2')->assertOk()
            ->assertViewHas('decks', function ($decks) use ($expected) {
                return $decks['hsk2'] === array_map(function ($item) {
                    return ['word' => $item['word'], 'pinyin' => $item['pinyin'], 'definition' => $item['meaning']];
                }, $expected);
            });
        $this->get('/practice?level=2')->assertOk()->assertViewHas('words', $expected);
    }

    public function test_invalid_practice_level_is_rejected()
    {
        $this->actingAs(\App\Models\User::factory()->create());
        $this->getJson('/practice?level=99')->assertStatus(422);
        $this->get('/hsk/99')->assertNotFound();
    }

    public function test_dictionary_detail_links_back_to_the_hsk_page_and_filters()
    {
        $returnTo = '/hsk/2?page=5&q=t%E1%BB%AB&type=danh+t%E1%BB%AB';
        $this->get(route('dictionary.index', ['word' => '学习', 'return_to' => $returnTo]))
            ->assertOk()->assertSee('href="'.e($returnTo).'"', false)->assertSee('Quay lại danh sách từ');

        $this->get(route('dictionary.index', ['word' => '学习', 'return_to' => '//example.com/hsk/2?page=5']))
            ->assertOk()->assertDontSee('Quay lại danh sách từ');
    }
}
