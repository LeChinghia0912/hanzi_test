<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PersonalNotebookController extends Controller
{
    public function index(Request $request)
    {
        $notebooks = $request->user()->personalNotebooks()->withCount('wordLinks')->orderBy('name')->get();

        return view('pages.notebooks.index', ['notebooks' => $notebooks, 'notebook' => null]);
    }

    public function show(Request $request, $id)
    {
        $notebook = $request->user()->personalNotebooks()->findOrFail($id);

        return view('pages.notebooks.index', ['notebooks' => [], 'notebook' => $notebook]);
    }

    public function store(Request $request)
    {
        $data = $this->validateDetails($request);
        $notebook = $request->user()->personalNotebooks()->create($data);

        return response()->json($notebook->only(['id', 'name', 'description']), 201);
    }

    public function update(Request $request, $id)
    {
        $notebook = $request->user()->personalNotebooks()->findOrFail($id);
        $notebook->update($this->validateDetails($request, $notebook->id));

        return response()->json($notebook->only(['id', 'name', 'description']));
    }

    public function destroy(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $notebook = $request->user()->personalNotebooks()->lockForUpdate()->findOrFail($id);
            if ($notebook->wordLinks()->exists()) {
                throw ValidationException::withMessages(['notebook' => 'Hãy chuyển hoặc xóa các từ trong sổ tay trước khi xóa sổ tay.']);
            }
            $notebook->delete();
        }, 3);

        return response()->json(['deleted' => true]);
    }

    private function validateDetails(Request $request, $id = null)
    {
        $name = Rule::unique('personal_notebooks')->where('user_id', $request->user()->id);
        if ($id !== null) {
            $name->ignore($id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:80', $name],
            'description' => 'nullable|string|max:255',
            'parent_id' => 'prohibited',
        ], ['name.unique' => 'Bạn đã có sổ tay mang tên này.']);
    }
}
