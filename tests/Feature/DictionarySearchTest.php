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

    public function test_wildcards_are_literal_and_traditional_characters_are_searchable()
    {
        Word::create(['simplified' => '测试读词', 'traditional' => '測試讀詞']);
        $this->assertContains('测试读词', app(DictionarySearchService::class)->query('讀')->pluck('simplified')->all());
        $this->assertSame(0, app(DictionarySearchService::class)->query('%_!')->count());
        $this->getJson('/api/v1/suggest?q=')->assertExactJson(['suggestions' => []]);
        $this->getJson('/dictionary?word[]=x')->assertStatus(422);
    }
}
