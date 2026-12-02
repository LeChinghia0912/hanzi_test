<?php

namespace App\Http\Controllers;

use App\Models\VocabularyImport;
use App\Models\Word;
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
        $existing = $import ? Word::whereIn('simplified', array_column($import->payload['words'], 'word'))->pluck('simplified')->all() : [];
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
        return redirect()->route('admin.vocabulary', ['preview' => $id])->with('status', 'Đã nhập từ vựng vào cơ sở dữ liệu.');
    }
}
