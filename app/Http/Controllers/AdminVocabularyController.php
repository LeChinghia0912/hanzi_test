<?php

namespace App\Http\Controllers;

use App\Models\VocabularyImport;
use App\Models\Word;
use App\Services\ManualVocabularyImportService;
use App\Services\VocabularyExcelReader;
use App\Services\VocabularyImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminVocabularyController extends Controller
{
    public function index(Request $request)
    {
        $import = $request->filled('preview')
            ? VocabularyImport::where('user_id', $request->user()->id)->findOrFail($request->query('preview')) : null;
        $history = VocabularyImport::where('user_id', $request->user()->id)->whereNotNull('imported_at')->latest()->limit(10)->get();
        $existing = $import && !$import->imported_at
            ? Word::whereIn('simplified', array_column($import->payload['words'], 'word'))->pluck('simplified')->all() : [];
        return response()->view('pages.admin.vocabulary', compact('import', 'history', 'existing'))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function preview(Request $request, VocabularyExcelReader $reader)
    {
        $data = $request->validate(['file' => 'required|file|max:5120|mimes:xlsx',
            'title' => 'required|string|max:200', 'level' => 'required|integer|between:1,6']);
        $payload = $reader->read($request->file('file')->getRealPath());
        $import = VocabularyImport::create(['id' => (string) Str::uuid(), 'user_id' => $request->user()->id,
            'filename' => mb_substr($request->file('file')->getClientOriginalName(), 0, 255),
            'title' => $data['title'], 'level' => $data['level'], 'payload' => $payload, 'expires_at' => now()->addHours(2)]);
        return redirect()->route('admin.vocabulary', ['preview' => $import->id]);
    }

    public function store(Request $request, string $id, VocabularyImportService $service)
    {
        $service->commit($id, $request->user()->id);
        return redirect()->route('admin.vocabulary', ['preview' => $id])->with('status', 'Đã xử lý file Excel.');
    }

    public function storeManual(Request $request, ManualVocabularyImportService $service)
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:100', 'regex:/\A(?=.*\p{Han})[\p{Han}\p{Zs}·・]+\z/u'],
            'hsk_level' => ['required', 'integer', 'between:1,6'],
            'pinyin' => ['nullable', 'string', 'max:150'],
            'definition' => ['nullable', 'string', 'max:1500'],
            'examples' => ['nullable', 'string', 'max:8000'],
            'related_words' => ['nullable', 'string', 'max:1200'],
        ], [
            'word.required' => 'Hãy nhập từ vựng cần lưu.',
            'word.regex' => 'Nhập từ vựng bằng chữ Hán.',
            'hsk_level.required' => 'Hãy chọn cấp độ HSK.',
            'hsk_level.between' => 'Chọn cấp độ từ HSK 1 đến HSK 6.',
        ]);
        $result = $service->import($data);
        $missing = array_keys(array_filter([
            'câu ví dụ' => $result['missing_examples'],
            'từ liên quan' => $result['missing_related'],
        ]));
        $status = 'Đã lưu từ “'.$result['word'].'” vào từ điển và bộ HSK '.$data['hsk_level'].'.';
        if ($missing) {
            $status .= ' AI chưa bổ sung được '.implode(' và ', $missing).'.';
        }

        return redirect()->to(route('admin.vocabulary').'#manual-import')
            ->with('manual_status', $status)->with('manual_word', $result['word'])
            ->with('manual_hsk_level', (int) $data['hsk_level']);
    }
}
