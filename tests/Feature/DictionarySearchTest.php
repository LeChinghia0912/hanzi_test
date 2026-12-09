<?php

namespace Tests\Feature;

use App\Models\Word;
use App\Services\DictionaryCrawlerService;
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

    public function test_dictionary_header_displays_abbreviations_for_types_stored_in_meanings(): void
    {
        Http::fake();
        $word = Word::create(['simplified' => '例测戊', 'pinyin' => 'lìcè wǔ', 'hsk_level' => 3]);
        $word->meanings()->create(['definition_vi' => '(tính từ / động từ), phù hợp']);
        $word->meanings()->create(['definition_vi' => '(khẩu ngữ), hợp hoàn cảnh']);

        $this->get(route('dictionary.show', ['word' => $word->simplified]))->assertOk()
            ->assertSeeInOrder(['HSK 3', 'aria-label="Từ loại"', '>adj.</span>', 'Tính từ', '>v.</span>', 'Động từ', 'aria-label="Thao tác nhanh"'], false)
            ->assertDontSee('data-part-of-speech="khẩu ngữ"', false);
        Http::assertNothingSent();
    }

    public function test_dictionary_page_retries_temporary_remote_lookup_errors_once()
    {
        Http::fake(['https://dict.minhqnd.com/api/v1/lookup*' => Http::sequence()
            ->pushStatus(503)
            ->pushStatus(404)]);

        $this->get('/dictionary?word='.urlencode('龘靐龘靐龘靐'))
            ->assertOk()
            ->assertViewHas('error', null)
            ->assertViewHas('data', fn ($data) => $data['exists'] === false);
        Http::assertSentCount(2);
    }

    public function test_lookup_api_returns_not_found_without_retrying()
    {
        Http::fake(['https://dict.minhqnd.com/api/v1/lookup*' => Http::sequence()
            ->push(['exists' => false], 404)]);

        $this->getJson('/api/v1/lookup?word='.urlencode('龘靐龘靐龘靐'))
            ->assertNotFound()
            ->assertExactJson(['exists' => false]);
        Http::assertSentCount(1);
    }

    public function test_remote_entries_are_saved_and_crawler_refresh_keeps_saved_examples()
    {
        $hanzi = '试存丁';
        Http::fake(['https://dict.minhqnd.com/api/v1/lookup*' => Http::response([
            'exists' => true,
            'word' => $hanzi,
            'results' => [[
                'lang_code' => 'zh',
                'pinyin' => 'shìcún dīng',
                'meanings' => [
                    ['definition' => 'mục nhập tự động', 'pos' => 'Danh từ'],
                    ['definition' => 'mục nhập tự động', 'pos' => 'Động từ'],
                ],
            ]],
        ])]);

        $this->get(route('dictionary.index', ['word' => $hanzi]))->assertOk()
            ->assertSee('mục nhập tự động')->assertSee('Danh từ')->assertSee('Động từ');
        $word = Word::where('simplified', $hanzi)->firstOrFail();
        $this->assertSame('dictionary_api', $word->source);
        $word->examples()->create([
            'source' => 'gemini', 'sentence_cn' => '我看了试存丁。', 'sentence_pinyin' => 'Wǒ kàn le shìcún dīng.',
            'sentence_vi' => 'Tôi đã xem mục nhập tự động.',
        ]);
        $word->relations()->create(['related_word' => '记录', 'source' => 'admin_manual']);
        $this->getJson('/api/v1/lookup?word='.urlencode($hanzi))->assertOk()
            ->assertJsonPath('results.0.parts_of_speech', ['Danh từ', 'Động từ'])
            ->assertJsonPath('results.0.examples.0.sentence_vi', 'Tôi đã xem mục nhập tự động.');
        Http::assertSentCount(1);

        $this->assertNotNull(app(DictionaryCrawlerService::class)->crawlAndSave($hanzi, false));
        $this->assertSame(['gemini'], $word->examples()->pluck('source')->all());
        $this->assertSame(['记录'], $word->relations()->where('source', 'admin_manual')->pluck('related_word')->all());
        Http::assertSentCount(2);
    }

    public function test_signed_in_chinese_lookup_offers_fallback_details_when_the_dictionary_api_fails()
    {
        Http::fake(['https://dict.minhqnd.com/api/v1/lookup*' => Http::response([], 503)]);
        $word = '龘靐龘靐龘靐';
        Word::create(['simplified' => $word.'词']);

        $this->actingAs((new \App\Models\User())->forceFill(['id' => 0]));
        $this->get(route('dictionary.index', ['word' => $word]))
            ->assertOk()->assertSee($word.'词');
        Http::assertNothingSent();

        $this->get(route('dictionary.index', ['word' => $word, 'detail' => 1]))
            ->assertOk()
            ->assertSee('data-translation-details hidden', false)
            ->assertDontSee($word.'词')
            ->assertDontSee('Không thể tra cứu');
        Http::assertSentCount(2);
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
            ->assertOk()
            ->assertSee('data-dictionary-translation="/dictionary/translation"', false)
            ->assertSee('data-lookup-url="/dictionary"', false)
            ->assertSee('<a class="card card-hover dictionary-match">', false);
        Http::assertNothingSent();
    }
}
