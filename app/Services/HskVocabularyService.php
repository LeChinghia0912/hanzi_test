<?php

namespace App\Services;

use App\Models\Notebook;
use App\Models\Word;
use Illuminate\Support\Facades\DB;

class HskVocabularyService
{
    public function addManualWord(Word $word, int $level, string $meaning): void
    {
        $slug = 'manual-hsk-'.$level;
        DB::table('notebooks')->upsert([[
            'slug' => $slug, 'title' => 'HSK '.$level.' · Từ nhập tay', 'type' => 'hsk',
            'level' => $level, 'source' => 'admin_manual', 'is_public' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]], ['slug'], ['slug']);
        $notebook = Notebook::where('slug', $slug)->lockForUpdate()->firstOrFail();
        $links = DB::table('notebook_words')->where('notebook_id', $notebook->id);
        $link = (clone $links)->where('word_id', $word->id)->lockForUpdate()->first();
        if ($link) {
            if ($meaning !== '' && $meaning !== $link->custom_meaning) {
                DB::table('notebook_words')->where('id', $link->id)->update([
                    'custom_meaning' => $meaning, 'updated_at' => now(),
                ]);
            }

            return;
        }

        $last = (clone $links)->orderByDesc('order_num')->lockForUpdate()->first(['order_num']);
        DB::table('notebook_words')->insert([
            'notebook_id' => $notebook->id, 'word_id' => $word->id,
            'order_num' => ($last->order_num ?? 0) + 1,
            'custom_meaning' => $meaning !== '' ? $meaning : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $notebook->increment('total_words');
    }

    public function words(int $level): array
    {
        $notebooks = Notebook::where('type', 'hsk')->where('level', $level)
            ->where('is_public', true)->with('words.meanings')->orderBy('id')->get();
        $words = $notebooks->flatMap(function ($notebook) {
            return $notebook->words->map(function ($word) {
                return [
                    'word' => $word->simplified,
                    'pinyin' => $word->pivot->custom_pinyin ?: $word->pinyin,
                    'meaning' => $word->pivot->custom_meaning ?: optional($word->meanings->first())->definition_vi,
                ];
            });
        });
        // An entire imported collection supersedes the samples. Individual manual additions keep them available.
        $hasImportedCollection = $notebooks->contains(fn ($notebook) => $notebook->source !== 'admin_manual' && $notebook->words->isNotEmpty());
        if (!$hasImportedCollection && $level >= 3) {
            $words = $words->concat($this->samples($level));
        }

        return $words->unique('word')->values()->all();
    }

    public function catalog(): array
    {
        $catalog = [];
        foreach (range(1, 6) as $level) {
            $words = $this->words($level);
            $catalog[$level] = ['count' => count($words), 'examples' => array_slice(array_column($words, 'word'), 0, 6)];
        }
        return $catalog;
    }

    private function samples(int $level): array
    {
        $datasets = [
            1 => [
                ['word' => '你好', 'pinyin' => 'nǐ hǎo', 'meaning' => 'Xin chào; chào hỏi.'],
                ['word' => '谢谢', 'pinyin' => 'xièxie', 'meaning' => 'Cảm ơn.'],
                ['word' => '再见', 'pinyin' => 'zàijiàn', 'meaning' => 'Tạm biệt; hẹn gặp lại.'],
                ['word' => '高兴', 'pinyin' => 'gāoxìng', 'meaning' => 'Vui vẻ; phấn khởi.'],
                ['word' => '朋友', 'pinyin' => 'péngyou', 'meaning' => 'Bạn bè.'],
                ['word' => '学习', 'pinyin' => 'xuéxí', 'meaning' => 'Học tập; rèn luyện.'],
                ['word' => '喜欢', 'pinyin' => 'xǐhuan', 'meaning' => 'Thích; yêu thích.'],
                ['word' => '吃', 'pinyin' => 'chī', 'meaning' => 'Ăn.'],
                ['word' => '喝', 'pinyin' => 'hē', 'meaning' => 'Uống.'],
                ['word' => '水', 'pinyin' => 'shuǐ', 'meaning' => 'Nước.'],
                ['word' => '苹果', 'pinyin' => 'píngguǒ', 'meaning' => 'Quả táo.'],
                ['word' => '中国', 'pinyin' => 'Zhōngguó', 'meaning' => 'Trung Quốc.'],
            ],
            2 => [
                ['word' => '帮助', 'pinyin' => 'bāngzhù', 'meaning' => 'Giúp đỡ; tương trợ.'],
                ['word' => '唱歌', 'pinyin' => 'chàng gē', 'meaning' => 'Ca hát.'],
                ['word' => '运动', 'pinyin' => 'yùndòng', 'meaning' => 'Thể dục; vận động.'],
                ['word' => '便宜', 'pinyin' => 'piányi', 'meaning' => 'Rẻ; giá cả thấp.'],
                ['word' => '时间', 'pinyin' => 'shíjiān', 'meaning' => 'Thời gian; thời khắc.'],
                ['word' => '虽然', 'pinyin' => 'suīrán', 'meaning' => 'Mặc dù; dẫu rằng.'],
                ['word' => '但是', 'pinyin' => 'dànshì', 'meaning' => 'Nhưng; tuy nhiên.'],
                ['word' => '准备', 'pinyin' => 'zhǔnbèi', 'meaning' => 'Chuẩn bị; sẵn sàng.'],
            ],
            3 => [
                ['word' => '打算', 'pinyin' => 'dǎsuàn', 'meaning' => 'Dự định; tính toán.'],
                ['word' => '环境', 'pinyin' => 'huánjìng', 'meaning' => 'Môi trường; hoàn cảnh.'],
                ['word' => '相信', 'pinyin' => 'xiāngxìn', 'meaning' => 'Tin tưởng; tin cậy.'],
                ['word' => '解决', 'pinyin' => 'jiějué', 'meaning' => 'Giải quyết (vấn đề).'],
                ['word' => '清楚', 'pinyin' => 'qīngchu', 'meaning' => 'Rõ ràng; hiểu thấu.'],
                ['word' => '机会', 'pinyin' => 'jīhuì', 'meaning' => 'Cơ hội; thời cơ.'],
            ],
            4 => [
                ['word' => '安排', 'pinyin' => 'ānpái', 'meaning' => 'Sắp xếp; bố trí.'],
                ['word' => '成功', 'pinyin' => 'chénggōng', 'meaning' => 'Thành công.'],
                ['word' => '坚持', 'pinyin' => 'jiānchí', 'meaning' => 'Kiên trì; giữ vững.'],
                ['word' => '丰富', 'pinyin' => 'fēngfù', 'meaning' => 'Phong phú; dồi dào.'],
                ['word' => '严格', 'pinyin' => 'yángé', 'meaning' => 'Nghiêm khắc; chặt chẽ.'],
            ],
            5 => [
                ['word' => '把握', 'pinyin' => 'bǎwò', 'meaning' => 'Nắm bắt; chắc chắn.'],
                ['word' => '采取', 'pinyin' => 'cǎiqǔ', 'meaning' => 'Áp dụng; thực hiện.'],
                ['word' => '概念', 'pinyin' => 'gàiniàn', 'meaning' => 'Khái niệm; ý niệm.'],
                ['word' => '面临', 'pinyin' => 'miànlín', 'meaning' => 'Đối mặt; đứng trước.'],
            ],
            6 => [
                ['word' => '按揭', 'pinyin' => 'ànjiē', 'meaning' => 'Thế chấp mua nhà (vay trả góp).'],
                ['word' => '阐述', 'pinyin' => 'chǎnshù', 'meaning' => 'Trình bày rõ ràng; giải thích cặn kẽ.'],
                ['word' => '颠簸', 'pinyin' => 'diānbǒ', 'meaning' => 'Xóc; tròng trành; gập ghềnh.'],
                ['word' => '捍卫', 'pinyin' => 'hànwèi', 'meaning' => 'Bảo vệ; bảo vệ kiên định.'],
            ]
        ];

        return $datasets[$level] ?? [];
    }
}
