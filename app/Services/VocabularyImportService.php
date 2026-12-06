<?php

namespace App\Services;

use App\Models\Meaning;
use App\Models\Notebook;
use App\Models\VocabularyImport;
use App\Models\Word;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VocabularyImportService
{
    public function commit(string $id, int $userId): VocabularyImport
    {
        return DB::transaction(function () use ($id, $userId) {
            $import = VocabularyImport::where('user_id', $userId)->lockForUpdate()->findOrFail($id);
            if ($import->imported_at) return $import;
            if ($import->expires_at->isPast()) $this->fail('Bản xem trước đã hết hạn. Vui lòng tải lại file.');
            if ($import->payload['errors'] || !$import->payload['words']) $this->fail('Hãy sửa các dòng lỗi trong Excel rồi tải lại trước khi nhập.');
            $newWords = [];
            $skipped = 0;
            $meanings = 0;
            foreach ($import->payload['words'] as $item) {
                if (Word::where('simplified', $item['word'])->lockForUpdate()->first(['id'])) {
                    $skipped++;
                    continue;
                }
                if (count($item['meanings']) > 255) {
                    $this->fail('Từ “'.$item['word'].'” vượt giới hạn 255 nghĩa. Chưa lưu lần nhập này.');
                }
                $word = Word::create([
                    'simplified' => $item['word'], 'pinyin' => $item['pinyin'],
                    'pinyin_clean' => Str::ascii($item['pinyin']), 'hsk_level' => $import->level,
                    'source' => 'excel_import',
                ]);
                foreach ($item['meanings'] as $index => $definition) {
                    Meaning::create(['word_id' => $word->id, 'definition_vi' => $definition,
                        'source' => 'excel_import', 'order_num' => $index + 1]);
                    $meanings++;
                }
                $newWords[$word->id] = [
                    'custom_pinyin' => $item['pinyin'], 'custom_meaning' => implode('; ', $item['meanings']),
                ];
            }

            $notebook = null;
            if ($newWords) {
                $notebook = Notebook::lockForUpdate()->firstOrCreate([
                    'slug' => 'excel-hsk-'.$import->level.'-'.substr(hash('sha256', $import->title), 0, 24),
                ], [
                    'title' => $import->title, 'type' => 'hsk', 'level' => $import->level,
                    'description' => 'Từ vựng nhập từ Excel bởi quản trị viên.', 'source' => 'excel_import', 'is_public' => true,
                ]);
                $order = (int) DB::table('notebook_words')->where('notebook_id', $notebook->id)->max('order_num');
                foreach ($newWords as $wordId => $attributes) {
                    $notebook->words()->attach($wordId, $attributes + ['order_num' => ++$order]);
                }
                $notebook->update(['total_words' => $notebook->words()->count()]);
            }
            $import->update(['imported_at' => now(), 'result' => ['created' => count($newWords), 'skipped' => $skipped,
                'meanings' => $meanings, 'total' => count($import->payload['words']), 'notebook_id' => $notebook?->id]]);
            return $import;
        }, 3);
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['import' => $message]);
    }
}
