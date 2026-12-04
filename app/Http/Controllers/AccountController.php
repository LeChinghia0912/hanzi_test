<?php

namespace App\Http\Controllers;

use App\Services\HskVocabularyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function words(Request $request)
    {
        return response()->json($this->savedWords($request));
    }

    private function savedWords(Request $request)
    {
        return DB::table('saved_words')->where('user_id', $request->user()->id)
            ->orderByDesc('id')->get(['word', 'pinyin', 'definition', 'created_at as savedAt']);
    }

    public function saveWord(Request $request)
    {
        $data = $request->validate(['word' => 'required|string|max:100', 'pinyin' => 'nullable|string|max:255', 'definition' => 'nullable|string|max:5000']);
        DB::table('saved_words')->upsert([[
            'user_id' => $request->user()->id, 'word' => $data['word'],
            'pinyin' => $data['pinyin'] ?? '', 'definition' => $data['definition'] ?? '',
            'created_at' => now(), 'updated_at' => now(),
        ]], ['user_id', 'word'], ['pinyin', 'definition', 'updated_at']);
        return response()->json($this->savedWords($request));
    }

    public function deleteWord(Request $request)
    {
        $data = $request->validate(['word' => 'required|string|max:100']);
        DB::table('saved_words')->where('user_id', $request->user()->id)->where('word', $data['word'])->delete();
        return response()->json($this->savedWords($request));
    }

    public function importWords(Request $request)
    {
        $data = $request->validate([
            'words' => 'required|array|min:1|max:1000',
            'words.*.word' => 'required|string|max:100|distinct',
            'words.*.pinyin' => 'nullable|string|max:255',
            'words.*.definition' => 'nullable|string|max:5000',
        ]);
        $rows = array_map(function ($word) use ($request) {
            return ['user_id' => $request->user()->id, 'word' => $word['word'],
                'pinyin' => $word['pinyin'] ?? '', 'definition' => $word['definition'] ?? '',
                'created_at' => now(), 'updated_at' => now()];
        }, $data['words']);
        // Existing server entries take precedence over the old browser copy.
        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('saved_words')->insertOrIgnore($chunk);
            }
        });
        return response()->json($this->savedWords($request));
    }

    public function progress(Request $request, HskVocabularyService $service)
    {
        $data = $request->validate(['word' => 'required|string|max:100', 'level' => 'required|integer|between:0,6', 'remembered' => 'required|boolean']);
        if ($data['level'] > 0 && !in_array($data['word'], array_column($service->words($data['level']), 'word'), true)) {
            throw ValidationException::withMessages(['word' => 'Từ không thuộc bộ HSK đã chọn.']);
        }
        DB::table('learning_progress')->upsert([[
            'user_id' => $request->user()->id, 'word' => $data['word'], 'level' => $data['level'],
            'remembered' => $data['remembered'], 'created_at' => now(), 'updated_at' => now(),
        ]], ['user_id', 'word', 'level'], ['remembered', 'updated_at']);
        return response()->json(['saved' => true]);
    }

    public function result(Request $request, HskVocabularyService $service)
    {
        $data = $request->validate([
            'attempt_id' => 'required|uuid', 'level' => 'required|integer|between:1,6',
            'answers' => 'required|array|min:1|max:20',
            'answers.*.word' => 'required|string|max:100|distinct',
            'answers.*.answer' => 'required|string|max:5000',
        ]);
        $words = collect($service->words($data['level']))->keyBy('word');
        $correct = 0;
        foreach ($data['answers'] as $answer) {
            if (!$words->has($answer['word'])) {
                throw ValidationException::withMessages(['answers' => 'Bài làm chứa từ không thuộc bộ HSK đã chọn.']);
            }
            $correct += $words[$answer['word']]['meaning'] === $answer['answer'] ? 1 : 0;
        }
        DB::transaction(function () use ($request, $data, $correct) {
            $inserted = DB::table('practice_results')->insertOrIgnore([
                'user_id' => $request->user()->id, 'attempt_id' => $data['attempt_id'], 'level' => $data['level'],
                'total' => count($data['answers']), 'correct' => $correct, 'created_at' => now(), 'updated_at' => now(),
            ]);
            // Retrying the same attempt must not change coverage with a new payload.
            if ($inserted) {
                DB::table('practice_word_progress')->insertOrIgnore(array_map(function ($answer) use ($request, $data) {
                    return ['user_id' => $request->user()->id, 'level' => $data['level'],
                        'word' => $answer['word'], 'created_at' => now(), 'updated_at' => now()];
                }, $data['answers']));
            }
            });
        return response()->json(['saved' => true]);
    }

    public function dashboard(Request $request, HskVocabularyService $service)
    {
        $request->validate([
            'memory' => 'nullable|in:all,remembered,forgotten',
            'memory_level' => 'nullable|integer|between:0,6',
            'word_page' => 'nullable|integer|min:1',
        ]);
        $userId = $request->user()->id;
        $savedCount = DB::table('saved_words')->where('user_id', $userId)->count();
        $progress = DB::table('learning_progress')->where('user_id', $userId)->get();
        $levels = [];
        $catalogWords = [];
        foreach (range(1, 6) as $level) {
            $catalogWords[$level] = collect($service->words($level))->keyBy('word');
            $words = $catalogWords[$level]->keys()->all();
            $levels[] = ['level' => $level, 'total' => count($words), 'remembered' => $progress->where('level', $level)->where('remembered', true)->whereIn('word', $words)->count()];
        }
        $memory = $request->input('memory') ?: 'all';
        $memoryLevel = $request->input('memory_level');
        $memoryQuery = DB::table('learning_progress')->where('user_id', $userId);
        if ($memoryLevel !== null && $memoryLevel !== '') {
            $memoryQuery->where('level', (int) $memoryLevel);
        }
        $memoryCounts = [
            'remembered' => (clone $memoryQuery)->where('remembered', true)->count(),
            'forgotten' => (clone $memoryQuery)->where('remembered', false)->count(),
        ];
        if ($memory !== 'all') {
            $memoryQuery->where('remembered', $memory === 'remembered');
        }
        $memoryWords = $memoryQuery->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(12, ['*'], 'word_page')->withQueryString();
        $notebookWords = DB::table('saved_words')->where('user_id', $userId)
            ->whereIn('word', $memoryWords->pluck('word'))->get()->keyBy('word');
        foreach ($memoryWords as $item) {
            $definition = isset($catalogWords[$item->level]) ? $catalogWords[$item->level]->get($item->word) : null;
            $notebookWord = $notebookWords->get($item->word);
            $item->pinyin = $definition['pinyin'] ?? ($notebookWord->pinyin ?? '');
            $item->definition = $definition['meaning'] ?? ($notebookWord->definition ?? '');
        }
        $results = DB::table('practice_results')->where('user_id', $userId)->orderByDesc('id')->paginate(10)->withQueryString();
        return view('pages.account.dashboard', compact('savedCount', 'levels', 'results', 'memory', 'memoryLevel', 'memoryCounts', 'memoryWords'));
    }
}
