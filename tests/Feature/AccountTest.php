<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HskVocabularyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_are_blocked_from_personal_pages_and_mutations()
    {
        foreach (['/notebooks', '/flashcards', '/practice', '/dashboard', '/profile'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        $this->getJson('/account/words')->assertUnauthorized();
        foreach (['/account/words', '/account/progress', '/account/results', '/api/v1/import-words'] as $path) {
            $this->postJson($path, [])->assertUnauthorized();
        }
        $this->deleteJson('/account/words', ['word' => 'test'])->assertUnauthorized();
        $this->get('/dictionary')->assertOk();
        $this->get('/hsk')->assertOk();
    }

    public function test_registration_hashes_password_and_cannot_grant_admin()
    {
        $email = Str::uuid().'@example.com';
        $this->post('/register', ['name' => 'Học viên', 'email' => $email, 'password' => 'password123', 'password_confirmation' => 'password123', 'terms' => '1', 'is_admin' => true])->assertRedirect('/dashboard');
        $user = User::where('email', $email)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertFalse($user->is_admin);
        $this->get('/login')->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/notebooks')->assertRedirect('/login');
    }

    public function test_registration_requires_confirmation_terms_and_unique_email()
    {
        $user = User::factory()->create();
        $this->post('/register', ['name' => 'Test', 'email' => $user->email, 'password' => '12345678', 'password_confirmation' => 'wrong'])->assertSessionHasErrors(['email', 'password', 'terms']);
        $this->assertGuest();
    }

    public function test_login_remember_logout_and_intended_destination()
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);
        $this->get('/notebooks')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password123', 'remember' => '1'])->assertRedirect('/notebooks');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
        $this->get('/notebooks')->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_failed_login_is_rate_limited()
    {
        $email = Str::uuid().'@example.com';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $response = $this->postJson('/login', ['email' => $email, 'password' => 'wrong']);
        $response->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertStringContainsString('quá nhiều lần', $response->json('errors.email.0'));
    }

    public function test_saved_words_are_persistent_and_scoped_to_user()
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $word = ['word' => '你好', 'pinyin' => 'nǐ hǎo', 'definition' => 'Xin chào'];
        $this->actingAs($owner)->postJson('/account/words', $word + ['user_id' => $other->id])->assertOk()->assertJsonCount(1);
        $this->postJson('/account/words', $word)->assertOk()->assertJsonCount(1);
        $this->actingAs($other)->getJson('/account/words')->assertExactJson([]);
        $this->deleteJson('/account/words', ['word' => '你好', 'user_id' => $owner->id])->assertOk();
        $this->actingAs($owner)->getJson('/account/words')->assertOk()->assertJsonFragment($word);
        $this->deleteJson('/account/words', ['word' => '你好'])->assertExactJson([]);
        $this->postJson('/account/words', ['word' => str_repeat('x', 101)])->assertUnprocessable();
    }

    public function test_progress_and_results_are_scoped_and_scored_by_server()
    {
        $this->mock(HskVocabularyService::class, function ($mock) {
            $mock->shouldReceive('words')->andReturn([['word' => '你好', 'pinyin' => 'nǐ hǎo', 'meaning' => 'Xin chào']]);
        });
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->postJson('/account/progress', ['word' => '你好', 'level' => 1, 'remembered' => true, 'user_id' => $other->id])->assertOk();
        $this->postJson('/account/progress', ['word' => '你好', 'level' => 1, 'remembered' => false])->assertOk();
        $this->assertSame(1, DB::table('learning_progress')->where('user_id', $owner->id)->count());
        $this->assertDatabaseHas('learning_progress', ['user_id' => $owner->id, 'word' => '你好', 'remembered' => false]);
        $this->get('/flashcards')->assertOk()->assertViewHas('flashcardProgress', [
            ['word' => '你好', 'level' => 1, 'remembered' => false],
        ]);
        $this->actingAs($other)->get('/flashcards')->assertOk()->assertViewHas('flashcardProgress', []);
        $this->actingAs($owner)->postJson('/account/progress', ['word' => '你好', 'level' => 1, 'remembered' => true])->assertOk();
        $this->get('/flashcards')->assertOk()->assertViewHas('flashcardProgress', [
            ['word' => '你好', 'level' => 1, 'remembered' => true],
        ]);
        $this->postJson('/account/progress', ['word' => 'invalid', 'level' => 1, 'remembered' => true])->assertUnprocessable();
        $attempt = ['attempt_id' => (string) Str::uuid(), 'level' => 1, 'answers' => [['word' => '你好', 'answer' => 'Sai']], 'correct' => 99];
        $this->postJson('/account/results', $attempt)->assertOk();
        $this->postJson('/account/results', $attempt)->assertOk();
        $this->assertSame(1, DB::table('practice_results')->where('user_id', $owner->id)->count());
        $this->assertDatabaseHas('practice_results', ['user_id' => $owner->id, 'total' => 1, 'correct' => 0]);
        $this->get('/dashboard')->assertOk()->assertSee('0/1');
        $this->actingAs($other)->get('/dashboard')->assertOk()->assertSee('Bạn chưa có bài luyện tập nào.');
    }

    public function test_shared_dictionary_import_requires_admin()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/import-words', ['words' => []])->assertForbidden();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user)->postJson('/api/v1/import-words', ['words' => []])->assertUnprocessable();
    }

    public function test_dashboard_memory_filters_pagination_and_account_isolation()
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach (range(1, 14) as $index) {
            DB::table('learning_progress')->insert([
                'user_id' => $owner->id, 'word' => 'owner-word-'.$index,
                'level' => 1, 'remembered' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('learning_progress')->insert([
            ['user_id' => $owner->id, 'word' => 'owner-forgotten', 'level' => 0, 'remembered' => false, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $other->id, 'word' => 'private-other-word', 'level' => 1, 'remembered' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $response = $this->actingAs($owner)->get('/dashboard?user_id='.$other->id.'&memory=remembered&memory_level=1');
        $response->assertOk()->assertDontSee('private-other-word')->assertDontSee('owner-forgotten');
        $response->assertViewHas('memoryCounts', ['remembered' => 14, 'forgotten' => 0]);
        $response->assertViewHas('memoryWords', function ($words) { return $words->count() === 12 && $words->total() === 14; });
        $this->get('/dashboard?memory=remembered&memory_level=1&word_page=2')->assertOk()
            ->assertViewHas('memoryWords', function ($words) { return $words->count() === 2; });
        $this->get('/profile?memory=forgotten&memory_level=0')->assertOk()->assertSee('owner-forgotten')
            ->assertViewHas('memoryCounts', ['remembered' => 0, 'forgotten' => 1]);
        $this->actingAs($other)->get('/dashboard?user_id='.$owner->id)->assertOk()
            ->assertSee('private-other-word')->assertDontSee('owner-forgotten')->assertDontSee('owner-word-');
        $this->getJson('/dashboard?memory=invalid')->assertUnprocessable();
    }

    public function test_practice_coverage_persists_and_is_scoped_to_user_and_level()
    {
        $this->mock(HskVocabularyService::class, function ($mock) {
            $mock->shouldReceive('words')->andReturn([
                ['word' => 'one', 'pinyin' => 'one', 'meaning' => 'first'],
                ['word' => 'two', 'pinyin' => 'two', 'meaning' => 'second'],
            ]);
        });
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $attempt = ['attempt_id' => (string) Str::uuid(), 'level' => 1,
            'answers' => [['word' => 'one', 'answer' => 'wrong']]];
        $this->actingAs($owner)->postJson('/account/results', $attempt)->assertOk();
        $this->assertDatabaseHas('practice_word_progress', ['user_id' => $owner->id, 'level' => 1, 'word' => 'one']);
        $this->get('/practice?level=1')->assertOk()->assertViewHas('practicedWords', ['one']);
        $this->get('/practice?level=2')->assertOk()->assertViewHas('practicedWords', []);
        $attempt['answers'] = [['word' => 'two', 'answer' => 'second']];
        $this->postJson('/account/results', $attempt)->assertOk();
        $this->assertDatabaseMissing('practice_word_progress', ['user_id' => $owner->id, 'word' => 'two']);
        $attempt['attempt_id'] = (string) Str::uuid();
        $attempt['answers'] = [['word' => 'invalid', 'answer' => 'second']];
        $this->postJson('/account/results', $attempt)->assertUnprocessable();
        $this->assertSame(1, DB::table('practice_word_progress')->where('user_id', $owner->id)->count());
        $this->actingAs($other)->get('/practice?level=1')->assertOk()->assertViewHas('practicedWords', []);
    }

    public function test_legacy_notebook_import_preserves_existing_entries()
    {
        $this->postJson('/account/words/import', ['words' => []])->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/account/words', ['word' => '你好', 'definition' => 'Current'])->assertOk();
        $this->postJson('/account/words/import', ['words' => [
            ['word' => '你好', 'definition' => 'Old'], ['word' => '学习', 'definition' => 'Học tập'],
        ]])->assertOk()->assertJsonCount(2)->assertJsonFragment(['definition' => 'Current']);
        $this->postJson('/account/words/import', ['words' => [['word' => '']]])->assertUnprocessable();
    }

    public function test_authenticated_learning_pages_render_and_data_is_not_cacheable()
    {
        $this->actingAs(User::factory()->create());
        foreach (['/notebooks', '/flashcards', '/practice', '/dashboard', '/profile'] as $path) {
            $response = $this->get($path)->assertOk()->assertSee('Tài khoản');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->postJson('/account/words', ['word' => '</script><script>alert(1)</script>', 'definition' => '<img src=x onerror=alert(1)>'])->assertOk();
        $this->get('/notebooks')->assertOk()->assertDontSee('</script><script>alert(1)</script>', false);
    }

    public function test_login_return_target_is_local_only()
    {
        $this->get('/login?return_to='.urlencode('https://example.com'))->assertSessionMissing('url.intended');
        $this->get('/login?return_to='.urlencode('/dictionary?word=test'))->assertSessionHas('url.intended', '/dictionary?word=test');
    }
}
