<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DictionaryController;
use App\Http\Controllers\PageController;

/*
|--------------------------------------------------------------------------
| Web Routes — HoaNgữ EdTech Chinese Learning Platform
|--------------------------------------------------------------------------
*/

// Trang chủ
Route::get('/', [PageController::class, 'home'])->name('home');

// Từ điển Trung - Việt
Route::get('/dictionary', [DictionaryController::class, 'index'])->name('dictionary.index');
Route::get('/dictionary/{word}', [DictionaryController::class, 'show'])->name('dictionary.show');

// Lộ trình học từ vựng HSK
Route::get('/hsk', [PageController::class, 'hsk'])->name('hsk.index');
Route::get('/hsk/{level}', [PageController::class, 'hskLevel'])->name('hsk.level');

// Sổ tay từ vựng
Route::get('/notebooks', [PageController::class, 'notebooks'])->name('notebooks.index');

// Ôn tập Flashcards 3D
Route::get('/flashcards', [PageController::class, 'flashcards'])->name('flashcards.index');

// Luyện tập & Trắc nghiệm
Route::get('/practice', [PageController::class, 'practice'])->name('practice.index');

// Xác thực & Tài khoản
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');
