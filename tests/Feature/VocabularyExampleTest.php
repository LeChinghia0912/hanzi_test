<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VocabularyExampleTest extends TestCase
{
    private const ENDPOINT = '/flashcards/examples';
    private const GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';
    private const WORD = ['word' => '学习', 'pinyin' => 'xuéxí', 'definition' => 'học', 'level' => 1];
    private const EXAMPLES = [
        ['sentence_cn' => '我学习中文。', 'pinyin' => 'Wǒ xuéxí Zhōngwén.', 'sentence_vi' => 'Tôi học tiếng Trung.'],
        ['sentence_cn' => '我们一起学习吧。', 'pinyin' => 'Wǒmen yìqǐ xuéxí ba.', 'sentence_vi' => 'Chúng ta cùng học nhé.'],
    ];

    public function test_valid_examples_are_reused_for_the_same_word_and_level(): void
    {
        $this->signIn();
        Http::fake([self::GEMINI_URL => $this->completedResponse()]);

        $this->postJson(self::ENDPOINT, self::WORD)->assertOk()->assertExactJson(['examples' => self::EXAMPLES]);
        $this->postJson(self::ENDPOINT, self::WORD)->assertOk()->assertExactJson(['examples' => self::EXAMPLES]);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $input = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $generationConfig = $request['generationConfig'];

            return $request->url() === self::GEMINI_URL
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && $generationConfig['responseMimeType'] === 'application/json'
                && $generationConfig['responseJsonSchema']['properties']['examples']['minItems'] === 2
                && $input['word'] === '学习'
                && $input['hsk_level'] === 1;
        });
    }

    public function test_upstream_failures_can_be_retried_without_caching_an_error(): void
    {
        $this->signIn();
        Http::fake([self::GEMINI_URL => Http::sequence()
            ->push(['error' => ['message' => 'private upstream error']], 500)
            ->push(['candidates' => [['finishReason' => 'MAX_TOKENS']]])
            ->push($this->completedResponse())]);

        $this->postJson(self::ENDPOINT, self::WORD)->assertStatus(502)->assertDontSee('private upstream error');
        $this->postJson(self::ENDPOINT, self::WORD)->assertStatus(502);
        $this->postJson(self::ENDPOINT, self::WORD)->assertOk();
        Http::assertSentCount(3);
    }

    public function test_guest_invalid_word_and_missing_configuration_do_not_call_gemini(): void
    {
        Http::fake();
        $this->postJson(self::ENDPOINT, self::WORD)->assertUnauthorized();

        $this->signIn();
        $this->postJson(self::ENDPOINT, ['word' => 'invalid', 'level' => 1])->assertJsonValidationErrors('word');

        config(['services.gemini.key' => null]);
        $this->postJson(self::ENDPOINT, self::WORD)->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_gemini_rate_limit_returns_a_specific_public_message(): void
    {
        $this->signIn();
        Http::fake([self::GEMINI_URL => Http::response(['error' => [
            'status' => 'RESOURCE_EXHAUSTED',
            'message' => 'private upstream quota details',
        ]], 429)]);

        $this->postJson(self::ENDPOINT, self::WORD)
            ->assertStatus(503)
            ->assertJsonPath('errors.examples.0', 'Tính năng ví dụ AI đang tạm dừng vì Gemini đã đạt giới hạn sử dụng.')
            ->assertDontSee('private upstream quota details');
    }

    public function test_dictionary_explanation_uses_its_own_schema_and_cache(): void
    {
        $endpoint = '/dictionary/explanation';
        $word = ['word' => '碗', 'pinyin' => 'wǎn', 'definition' => 'bát chén', 'level' => 3];
        $explanation = ['meaning' => '碗 chỉ cái bát hoặc chén dùng để đựng thức ăn.', 'usage' => '一碗饭 nghĩa là một bát cơm.'];

        $this->postJson($endpoint, $word)->assertUnauthorized();
        $this->signIn();
        Http::fake([self::GEMINI_URL => Http::sequence()
            ->push($this->completedResponse(['explanation' => ['meaning' => '', 'usage' => '']]))
            ->push($this->completedResponse(['explanation' => $explanation]))
            ->push($this->completedResponse())]);

        $this->postJson($endpoint, $word)->assertStatus(502);
        $this->postJson($endpoint, $word)->assertOk()->assertExactJson(['explanation' => $explanation]);
        $this->postJson(self::ENDPOINT, $word)->assertOk()->assertExactJson(['examples' => self::EXAMPLES]);
        $this->postJson($endpoint, $word)->assertOk()->assertExactJson(['explanation' => $explanation]);

        Http::assertSentCount(3);
        Http::assertSent(function (Request $request) {
            $input = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $schema = $request['generationConfig']['responseJsonSchema'];

            return $input['word'] === '碗' && $input['meaning_vi'] === 'bát chén'
                && $schema['required'] === ['explanation']
                && $schema['properties']['explanation']['required'] === ['meaning', 'usage'];
        });
    }

    public function test_translation_accepts_both_directions_and_an_empty_result(): void
    {
        $this->signIn();
        $entry = ['hanzi' => '简单', 'pinyin' => 'jiǎndān', 'meaning_vi' => 'đơn giản'];
        Http::fake([self::GEMINI_URL => Http::sequence()
            ->push($this->completedResponse(['translations' => [$entry]]))
            ->push($this->completedResponse(['translations' => [$entry]]))
            ->push($this->completedResponse(['translations' => []]))]);

        $this->postJson('/dictionary/translation', ['word' => 'đơn giản', 'direction' => 'vi-zh'])
            ->assertOk()->assertExactJson(['translations' => [$entry]]);
        $this->postJson('/dictionary/translation', ['word' => '简单', 'direction' => 'zh-vi'])
            ->assertOk()->assertExactJson(['translations' => [$entry]]);
        $this->postJson('/dictionary/translation', ['word' => 'abcxyz', 'direction' => 'vi-zh'])
            ->assertOk()->assertExactJson(['translations' => []]);
        $this->postJson('/dictionary/translation', ['word' => '简单', 'direction' => 'invalid'])
            ->assertJsonValidationErrors('direction');
        Http::assertSentCount(3);
    }

    private function signIn(): void
    {
        $this->actingAs(new User(['id' => 1]));
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
    }

    private function completedResponse(array $payload = ['examples' => self::EXAMPLES]): array
    {
        return [
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['role' => 'model', 'parts' => [
                    ['thought' => true, 'text' => 'Internal reasoning'],
                    ['text' => json_encode($payload)],
                ]],
            ]],
        ];
    }
}
