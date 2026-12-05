<?php

namespace Tests\Feature;

use App\Models\Word;
use App\Services\DictionarySearchService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DictionarySearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_character_search_returns_exact_and_containing_words_locally()
    {
        Http::fake();
        Word::firstOrCreate(['simplified' => '试读测试']);
        $this->getJson('/api/v1/suggest?q=' . urlencode('读'))
            ->assertOk()->assertJsonPath('suggestions.0', '读')
            ->assertJsonFragment(['读书']);
        $response = $this->get('/dictionary?word=' . urlencode('读'));
        $response->assertOk()->assertSee('读书')->assertSee('试读测试');
        $this->assertSame('读', $response->viewData('data')['word']);
        $this->assertNotContains('读', $response->viewData('matches')->pluck('simplified')->all());
        Http::assertNothingSent();
    }

    public function test_partial_query_without_exact_word_works_and_paginates()
    {
        Http::fake();
        for ($i = 0; $i < 26; $i++) {
            Word::create(['simplified' => '测试片段' . $i]);
        }
        $response = $this->get('/dictionary?word=' . urlencode('测试片段'));
        $response->assertOk();
        $this->assertSame(26, $response->viewData('matches')->total());
        $this->assertCount(24, $response->viewData('matches'));
        $response = $this->get('/dictionary?word=' . urlencode('测试片段') . '&page=2');
        $this->assertCount(2, $response->viewData('matches'));
        Http::assertNothingSent();
    }

    public function test_dictionary_detail_shows_related_words_with_shared_meanings()
    {
        Http::fake();
        $target = Word::create(['simplified' => '例测甲']);
        $synonym = Word::create(['simplified' => '例测乙']);
        $target->meanings()->create(['definition_vi' => 'cách diễn đạt thử nghiệm; lời giải thích thử nghiệm']);
        $synonym->meanings()->create(['definition_vi' => 'lời giải thích thử nghiệm']);

        $this->get('/dictionary?word='.urlencode($target->simplified))
            ->assertOk()->assertSee('Các từ liên quan')->assertSee($synonym->simplified)->assertDontSee('từ có chứa');
        Http::assertNothingSent();
    }

    public function test_wildcards_are_literal_and_traditional_characters_are_searchable()
    {
        Word::create(['simplified' => '测试读词', 'traditional' => '測試讀詞']);
        $this->assertContains('测试读词', app(DictionarySearchService::class)->query('讀')->pluck('simplified')->all());
        $this->assertSame(0, app(DictionarySearchService::class)->query('%_!')->count());
        $this->getJson('/api/v1/suggest?q=')->assertExactJson(['suggestions' => []]);
        $this->getJson('/dictionary?word[]=x')->assertStatus(422);
    }

    public function test_vietnamese_search_prioritizes_exact_meanings_and_only_uses_fallback_when_missing()
    {
        Http::fake();
        $partial = Word::firstOrCreate(['simplified' => '试验短语甲']);
        $exact = Word::firstOrCreate(['simplified' => '试验短语乙']);
        $partial->meanings()->create(['definition_vi' => 'rất giản dị thử nghiệm']);
        $exact->meanings()->create(['definition_vi' => 'giản dị thử nghiệm']);

        $response = $this->get('/dictionary?direction=vi-zh&word='.urlencode('giản dị thử nghiệm'));
        $response->assertOk()->assertSee('试验短语乙')->assertSee('试验短语甲')->assertDontSee('data-dictionary-translation=');
        $this->assertSame('试验短语乙', $response->viewData('matches')->first()->simplified);

        $this->actingAs((new \App\Models\User())->forceFill(['id' => 0]));
        $this->get('/dictionary?direction=vi-zh&word='.urlencode('không có mục kiểm thử 4193'))
            ->assertOk()->assertSee('data-dictionary-translation=');
        Http::assertNothingSent();
    }
}
