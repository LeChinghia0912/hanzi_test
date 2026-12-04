<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * Trang chủ
     */
    public function home()
    {
        return view('pages.home', ['catalog' => app(\App\Services\HskVocabularyService::class)->catalog()]);
    }

    /**
     * Tổng quan HSK
     */
    public function hsk()
    {
        return view('pages.hsk.index', ['catalog' => app(\App\Services\HskVocabularyService::class)->catalog()]);
    }

    /**
     * Chi tiết danh sách từ theo cấp độ HSK
     */
    public function hskLevel($level)
    {
        $level = (int)$level;
        if ($level < 1 || $level > 6) {
            abort(404, 'Cấp độ HSK không hợp lệ (chỉ từ 1 đến 6)');
        }

        $words = app(\App\Services\HskVocabularyService::class)->words($level);

        $partsOfSpeech = \App\Models\Word::whereIn('simplified', array_column($words, 'word'))
            ->with('partsOfSpeech')->get()->mapWithKeys(function ($word) {
                return [$word->simplified => $word->partsOfSpeech->pluck('name')->sort()->values()->all()];
            })->all();

        return view('pages.hsk.level', compact('level', 'words', 'partsOfSpeech'));
    }

    /**
     * Sổ tay từ vựng
     */
    public function notebooks()
    {
        return view('pages.notebooks.index');
    }

    /**
     * Flashcards
     */
    public function flashcards(Request $request)
    {
        $service = app(\App\Services\HskVocabularyService::class);
        $decks = [];
        foreach (range(1, 6) as $level) {
            $decks['hsk' . $level] = array_map(function ($item) {
                return ['word' => $item['word'], 'pinyin' => $item['pinyin'], 'definition' => $item['meaning']];
            }, $service->words($level));
        }
        $flashcardProgress = \Illuminate\Support\Facades\DB::table('learning_progress')
            ->where('user_id', $request->user()->id)->get(['word', 'level', 'remembered'])
            ->map(function ($row) {
                return ['word' => $row->word, 'level' => (int) $row->level, 'remembered' => (bool) $row->remembered];
            })->all();
        return view('pages.flashcards.index', compact('decks', 'flashcardProgress'));
    }

    /**
     * Luyện tập trắc nghiệm
     */
    public function practice(Request $request)
    {
        $request->validate(['level' => 'nullable|integer|between:1,6']);
        $level = (int) $request->input('level', 2);
        $words = app(\App\Services\HskVocabularyService::class)->words($level);
        $practicedWords = \Illuminate\Support\Facades\DB::table('practice_word_progress')
            ->where('user_id', $request->user()->id)->where('level', $level)
            ->pluck('word')->all();
        return view('pages.practice.index', compact('words', 'level', 'practicedWords'));
    }

    /**
     * Đăng nhập
     */
    public function login(Request $request)
    {
        $returnTo = $request->query('return_to');
        if (is_string($returnTo) && preg_match('#^/(dictionary|hsk)(/[^?]*)?(\?.*)?$#u', $returnTo) && !preg_match('/[\\\\\x00-\x1F]/', $returnTo)) {
            $request->session()->put('url.intended', $returnTo);
        }
        return view('pages.auth.login');
    }

    /**
     * Đăng ký
     */
    public function register()
    {
        return view('pages.auth.register');
    }
}
