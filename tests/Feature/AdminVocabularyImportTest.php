<?php

namespace Tests\Feature;

use App\Models\Notebook;
use App\Models\User;
use App\Models\VocabularyImport;
use App\Models\Word;
use App\Services\HskVocabularyService;
use App\Services\VocabularyExcelReader;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class AdminVocabularyImportTest extends TestCase
{
    use DatabaseTransactions;

    private function workbook(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'vocab');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Từ vựng" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $index => $row) {
            $xml .= '<row r="'.($index + 1).'">';
            foreach ($row as $col => $value) {
                $xml .= '<c r="'.chr(65 + $col).($index + 1).'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1, 'UTF-8').'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->close();
        $this->beforeApplicationDestroyed(function () use ($path) { @unlink($path); });
        return new UploadedFile($path, 'test.xlsx', null, null, true);
    }

    private function sample(): array
    {
        return [['STT', 'TỪ VỰNG', 'PINYIN', 'NHẬP ĐÁP ÁN', 'KẾT QUẢ', 'ĐÁP ÁN CHÍNH XÁC'],
            ['1', '试录甲', 'shì lù jiǎ', 'đáp án không dùng', 'SAI', 'đón'],
            ['2', '试录甲', 'shì lù jiǎ', 'bỏ qua', 'ĐÚNG', 'nhận'],
            ['3', '试录乙', 'shì lù yǐ', '', 'SAI', 'chụp ảnh'],
            ['4', '试录乙', 'shì lù yǐ', '', 'ĐÚNG', 'chụp ảnh']];
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        return $user;
    }

    private function preview(?array $rows = null, string $title = 'Bộ kiểm thử Excel'): VocabularyImport
    {
        $response = $this->post(route('admin.vocabulary.preview'), ['file' => $this->workbook($rows ?? $this->sample()),
            'title' => $title, 'level' => 3])->assertSessionHasNoErrors()->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return VocabularyImport::where('user_id', auth()->id())->findOrFail($query['preview']);
    }

    public function test_admin_only_on_all_endpoints()
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/vocabulary')->assertRedirect('/login');
        $this->post('/admin/vocabulary/preview')->assertRedirect('/login');
        $this->post('/admin/vocabulary/manual')->assertRedirect('/login');
        $this->post('/admin/vocabulary/test/import')->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/vocabulary')->assertForbidden();
        $this->post('/admin/vocabulary/preview')->assertForbidden();
        $this->post('/admin/vocabulary/manual')->assertForbidden();
        $this->post('/admin/vocabulary/test/import')->assertForbidden();
    }

    public function test_manual_entry_adds_the_word_once_to_the_selected_hsk_level()
    {
        $this->admin();
        Http::fake();
        config(['services.gemini.key' => 'test-key']);
        $this->get(route('admin.vocabulary'))->assertOk()->assertSee('Nhập tay')->assertSee('manual-hsk-level');
        $hsk = app(HskVocabularyService::class);
        $before = array_column($hsk->words(4), 'word');
        $input = [
            'word' => '试填甲',
            'hsk_level' => 4,
            'pinyin' => 'shì tián jiǎ',
            'definition' => 'nhập thử mục từ',
            'examples' => '我填写试填甲。 | Wǒ tiánxiě shì tián jiǎ. | Tôi điền mục từ thử.',
            'related_words' => "填表，填写\n填表",
        ];
        foreach (range(1, 2) as $attempt) {
            $this->post(route('admin.vocabulary.manual'), $input)
                ->assertSessionHasNoErrors()->assertRedirect(route('admin.vocabulary').'#manual-import');
        }
        $word = Word::where('simplified', $input['word'])->firstOrFail();
        $this->assertSame(4, $word->hsk_level);
        $this->assertSame('admin_manual', $word->source);
        $this->assertSame(['nhập thử mục từ'], $word->meanings()->pluck('definition_vi')->all());
        $this->assertSame(['Tôi điền mục từ thử.'], $word->examples()->pluck('sentence_vi')->all());
        $this->assertSame(['填表', '填写'], $word->relations()->orderBy('id')->pluck('related_word')->all());
        $notebook = Notebook::where('slug', 'manual-hsk-4')->firstOrFail();
        $this->assertSame(1, $notebook->total_words);
        $this->assertSame([$word->id], $notebook->words()->pluck('words.id')->all());
        $levelWords = array_column($hsk->words(4), 'word');
        $this->assertContains($word->simplified, $levelWords);
        $this->assertSame([], array_diff($before, $levelWords));
        $this->assertNotContains($word->simplified, array_column($hsk->words(3), 'word'));
        $this->get('/hsk/4')->assertOk()->assertSee($word->simplified);
        $this->get('/practice?level=4')->assertOk()->assertViewHas('words', fn ($words) => in_array($word->simplified, array_column($words, 'word'), true));
        $this->get('/flashcards')->assertOk()->assertViewHas('decks', fn ($decks) => in_array($word->simplified, array_column($decks['hsk4'], 'word'), true));
        Http::assertNothingSent();
    }

    public function test_manual_entry_requires_a_supported_hsk_level()
    {
        $this->admin();
        Http::fake();
        $this->post(route('admin.vocabulary.manual'), ['word' => '试填戊'])->assertSessionHasErrors('hsk_level');
        $this->post(route('admin.vocabulary.manual'), ['word' => '试填戊', 'hsk_level' => 7])->assertSessionHasErrors('hsk_level');
        $this->assertDatabaseMissing('words', ['simplified' => '试填戊']);
        Http::assertNothingSent();
    }

    public function test_manual_entry_uses_gemini_for_blank_fields_and_stores_the_result()
    {
        $this->admin();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(['manual_entry' => [
                'pinyin' => 'shì tián yǐ',
                'definition' => 'kết quả điền thử',
                'examples' => [
                    ['sentence_cn' => '我正在写试填乙。', 'pinyin' => 'Wǒ zhèngzài xiě shì tián yǐ.', 'sentence_vi' => 'Tôi đang viết mục thử.'],
                    ['sentence_cn' => '请检查试填乙。', 'pinyin' => 'Qǐng jiǎnchá shì tián yǐ.', 'sentence_vi' => 'Hãy kiểm tra mục thử.'],
                ],
                'related_words' => [['hanzi' => '填写', 'pinyin' => 'tiánxiě', 'meaning_vi' => 'điền']],
            ]])]]]]],
        ])]);
        $this->post(route('admin.vocabulary.manual'), ['word' => '试填乙', 'hsk_level' => 2])
            ->assertSessionHasNoErrors()->assertSessionHas('manual_hsk_level', 2)->assertRedirect();
        $word = Word::where('simplified', '试填乙')->firstOrFail();
        $this->assertSame('shì tián yǐ', $word->pinyin);
        $this->assertSame('gemini', $word->meanings()->firstOrFail()->source);
        $this->assertSame(2, $word->examples()->where('source', 'gemini')->count());
        $this->assertSame('填写', $word->related_suggestions[0]['hanzi']);
        $this->get(route('dictionary.index', ['word' => $word->simplified]))
            ->assertOk()->assertSee('Hãy kiểm tra mục thử.')->assertSee('填写');
        Http::assertSentCount(1);
    }

    public function test_manual_entry_saves_required_input_when_optional_ai_content_fails()
    {
        $this->admin();
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([], 503)]);

        $this->post(route('admin.vocabulary.manual'), [
            'word' => '试填丙', 'hsk_level' => 3, 'pinyin' => 'shì tián bǐng', 'definition' => 'nghĩa nhập tay',
        ])->assertSessionHasNoErrors()->assertSessionHas('manual_status', fn ($message) => str_contains($message, 'AI chưa bổ sung được'));
        $this->assertDatabaseHas('words', ['simplified' => '试填丙']);

        $this->from(route('admin.vocabulary'))->post(route('admin.vocabulary.manual'), ['word' => '试填丁', 'hsk_level' => 3])
            ->assertSessionHasErrors(['pinyin', 'definition']);
        $this->assertDatabaseMissing('words', ['simplified' => '试填丁']);
        Http::assertSentCount(2);
    }

    public function test_preview_merge_import_repeat_and_learning_integration()
    {
        $this->admin();
        $before = Word::count();
        $import = $this->preview();
        $this->assertSame($before, Word::count());
        $this->assertCount(2, $import->payload['words']);
        $this->assertSame(['đón', 'nhận'], $import->payload['words'][0]['meanings']);
        $this->get(route('admin.vocabulary', ['preview' => $import->id]))->assertOk()->assertSee('Nhập 2 từ mới')->assertDontSee('đáp án không dùng');
        $again = $this->preview(null, 'Bộ kiểm thử Excel khác');
        $this->get(route('admin.vocabulary', ['preview' => $again->id]))->assertOk()->assertSee('Nhập 2 từ mới');
        $this->post(route('admin.vocabulary.import', $import->id))->assertSessionHasNoErrors()->assertRedirect();
        $word = Word::where('simplified', '试录甲')->firstOrFail();
        $this->assertTrue($word->meanings()->where('definition_vi', 'nhận')->exists());
        $counts = [Word::count(), DB::table('meanings')->count(), DB::table('notebook_words')->count(), Notebook::count()];
        $this->post(route('admin.vocabulary.import', $import->id))->assertSessionHasNoErrors();
        $this->get(route('admin.vocabulary', ['preview' => $again->id]))->assertOk()
            ->assertSee('Tất cả từ trong file đã có trong từ điển.')->assertDontSee('Nhập 0 từ mới');
        $this->post(route('admin.vocabulary.import', $again->id))->assertSessionHasNoErrors();
        $this->assertSame($counts, [Word::count(), DB::table('meanings')->count(), DB::table('notebook_words')->count(), Notebook::count()]);
        $this->assertSame(2, $again->fresh()->result['skipped']);
        $this->assertNull($again->fresh()->result['notebook_id']);
        $this->assertContains($word->simplified, array_column(app(HskVocabularyService::class)->words(3), 'word'));
        $this->get(route('admin.vocabulary', ['preview' => $import->id]))->assertOk()->assertSee('Đã xử lý 2 từ');
    }

    public function test_invalid_rows_block_entire_import_and_expired_preview_cannot_commit()
    {
        $this->admin();
        $rows = $this->sample(); $rows[] = ['5', '学习', '', '', '', 'học'];
        $before = Word::count(); $import = $this->preview($rows);
        $this->assertCount(1, $import->payload['errors']);
        $this->post(route('admin.vocabulary.import', $import->id))->assertSessionHasErrors('import');
        $this->assertSame($before, Word::count());
        $import->update(['payload' => app(VocabularyExcelReader::class)->read($this->workbook($this->sample())->getPathname()), 'expires_at' => now()->subMinute()]);
        $this->post(route('admin.vocabulary.import', $import->id))->assertSessionHasErrors('import');
    }

    public function test_preview_is_scoped_to_its_owner()
    {
        $this->admin(); $import = $this->preview(); $this->admin();
        $this->get(route('admin.vocabulary', ['preview' => $import->id]))->assertNotFound();
        $this->post(route('admin.vocabulary.import', $import->id))->assertNotFound();
    }

    public function test_existing_dictionary_data_is_preserved()
    {
        $this->admin();
        $word = Word::create(['simplified' => '试录甲', 'hsk_level' => 5, 'is_verified' => true]);
        $word->meanings()->create(['definition_vi' => 'nghĩa có sẵn', 'order_num' => 1]);
        $originalWord = $word->fresh()->getAttributes();
        $import = $this->preview();
        $this->get(route('admin.vocabulary', ['preview' => $import->id]))->assertOk()
            ->assertSee('Bỏ qua vì đã có')->assertSee('Nhập 1 từ mới');
        $this->post(route('admin.vocabulary.import', $import->id))->assertSessionHasNoErrors();
        $this->assertSame($originalWord, $word->fresh()->getAttributes());
        $this->assertSame(['nghĩa có sẵn'], $word->meanings()->pluck('definition_vi')->all());
        $result = $import->fresh()->result;
        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(['试录乙'], Notebook::findOrFail($result['notebook_id'])->words()->pluck('simplified')->all());
    }

    public function test_upload_validation_and_unrecognized_workbook()
    {
        $this->admin();
        $this->post(route('admin.vocabulary.preview'), ['level' => 9])->assertSessionHasErrors(['file', 'title', 'level']);
        $this->post(route('admin.vocabulary.preview'), ['file' => $this->workbook([['NHẬP ĐÁP ÁN', 'KẾT QUẢ'], ['abc', 'ĐÚNG']]), 'title' => 'Test', 'level' => 3])->assertSessionHasErrors('file');
    }
}
