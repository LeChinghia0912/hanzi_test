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
            $notebook = Notebook::firstOrCreate(['slug' => 'excel-hsk-'.$import->level.'-'.substr(hash('sha256', $import->title), 0, 24)], [
                'title' => $import->title, 'type' => 'hsk', 'level' => $import->level,
                'description' => 'Từ vựng nhập từ Excel bởi quản trị viên.', 'source' => 'excel_import', 'is_public' => true,
            ]);
            $created = 0; $existing = 0; $meanings = 0;
            $order = (int) DB::table('notebook_words')->where('notebook_id', $notebook->id)->max('order_num');
            foreach ($import->payload['words'] as $item) {
                $word = Word::firstOrNew(['simplified' => $item['word']]);
                if ($word->exists) $existing++; else { $created++; $word->source = 'excel_import'; }
                if (!$word->pinyin) {
                    $word->pinyin = $item['pinyin'];
                    $word->pinyin_clean = Str::ascii($item['pinyin']);
                }
                $word->hsk_level = min($word->hsk_level ?: $import->level, $import->level);
                $word->save();
                foreach ($item['meanings'] as $definition) {
                    if (!$word->meanings()->where('definition_vi', $definition)->exists()) {
                        $nextOrder = (int) $word->meanings()->max('order_num') + 1;
                        if ($nextOrder > 255) $this->fail('Từ “'.$word->simplified.'” vượt giới hạn 255 nghĩa. Chưa lưu lần nhập này.');
                        Meaning::create(['word_id' => $word->id, 'definition_vi' => $definition, 'source' => 'excel_import', 'order_num' => $nextOrder]);
                        $meanings++;
                    }
                }
                $link = DB::table('notebook_words')->where('notebook_id', $notebook->id)->where('word_id', $word->id)->first();
                $notebook->words()->syncWithoutDetaching([$word->id => [
                    'order_num' => $link ? $link->order_num : ++$order,
                    'custom_pinyin' => $item['pinyin'], 'custom_meaning' => implode('; ', $item['meanings']),
                ]]);
            }
            $notebook->update(['total_words' => $notebook->words()->count()]);
            $import->update(['imported_at' => now(), 'result' => ['created' => $created, 'existing' => $existing,
                'meanings' => $meanings, 'total' => count($import->payload['words']), 'notebook_id' => $notebook->id]]);
            return $import;
        });
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['import' => $message]);
    }
}
