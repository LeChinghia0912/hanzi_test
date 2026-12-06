<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DictionaryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonalNotebookController;
use App\Http\Controllers\AdminVocabularyController;
use App\Http\Controllers\VocabularyAiController;

Route::middleware(['auth', 'can:import-dictionary'])->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/vocabulary');
    Route::get('/vocabulary', [AdminVocabularyController::class, 'index'])->name('admin.vocabulary');
    Route::post('/vocabulary/manual', [AdminVocabularyController::class, 'storeManual'])->middleware('throttle:10,1')->name('admin.vocabulary.manual');
    Route::post('/vocabulary/preview', [AdminVocabularyController::class, 'preview'])->middleware('throttle:10,1')->name('admin.vocabulary.preview');
    Route::post('/vocabulary/{id}/import', [AdminVocabularyController::class, 'store'])->middleware('throttle:10,1')->name('admin.vocabulary.import');
});

/*
|--------------------------------------------------------------------------
| Web Routes —  EdTech Chinese Learning Platform
|--------------------------------------------------------------------------
*/

// Trang chủ
Route::get('/', [PageController::class, 'home'])->name('home');

// Từ điển Trung - Việt
Route::get('/dictionary', [DictionaryController::class, 'index'])->name('dictionary.index');
Route::post('/dictionary/translation', [VocabularyAiController::class, 'translation'])->middleware(['auth', 'throttle:10,1'])->name('vocabulary.translation');
Route::post('/dictionary/related-words', [VocabularyAiController::class, 'relatedWords'])->middleware(['auth', 'throttle:10,1'])->name('vocabulary.related');
Route::post('/dictionary/explanation', [VocabularyAiController::class, 'explanation'])->middleware(['auth', 'throttle:10,1'])->name('vocabulary.explanation');
Route::get('/dictionary/{word}', [DictionaryController::class, 'show'])->name('dictionary.show');

// Lộ trình học từ vựng HSK
Route::get('/hsk', [PageController::class, 'hsk'])->name('hsk.index');
Route::get('/hsk/{level}', [PageController::class, 'hskLevel'])->name('hsk.level');

// Sổ tay từ vựng
Route::middleware('auth')->group(function () {
    Route::get('/notebooks', [PersonalNotebookController::class, 'index'])->name('notebooks.index');
    Route::get('/notebooks/{id}', [PersonalNotebookController::class, 'show'])->whereNumber('id')->name('notebooks.show');
    Route::post('/account/notebooks', [PersonalNotebookController::class, 'store']);
    Route::patch('/account/notebooks/{id}', [PersonalNotebookController::class, 'update'])->whereNumber('id');
    Route::delete('/account/notebooks/{id}', [PersonalNotebookController::class, 'destroy'])->whereNumber('id');
});

// Ôn tập Flashcards 3D
Route::get('/flashcards', [PageController::class, 'flashcards'])->middleware('auth')->name('flashcards.index');
Route::post('/flashcards/examples', [VocabularyAiController::class, 'examples'])->middleware(['auth', 'throttle:10,1'])->name('vocabulary.examples');

// Luyện tập & Trắc nghiệm
Route::get('/practice', [PageController::class, 'practice'])->middleware('auth')->name('practice.index');

// Xác thực & Tài khoản
Route::get('/login', [PageController::class, 'login'])->middleware('guest')->name('login');
Route::get('/register', [PageController::class, 'register'])->middleware('guest')->name('register');

Route::middleware('guest')->group(function () {
    Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [\App\Http\Controllers\AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [\App\Http\Controllers\AccountController::class, 'dashboard'])->name('profile');
    Route::get('/account/words', [\App\Http\Controllers\AccountController::class, 'words']);
    Route::post('/account/words', [\App\Http\Controllers\AccountController::class, 'saveWord']);
    Route::patch('/account/words', [\App\Http\Controllers\AccountController::class, 'moveWord']);
    Route::delete('/account/words', [\App\Http\Controllers\AccountController::class, 'deleteWord']);
    Route::post('/account/progress', [\App\Http\Controllers\AccountController::class, 'progress']);
    Route::post('/account/results', [\App\Http\Controllers\AccountController::class, 'result']);
});
