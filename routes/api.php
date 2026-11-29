<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DictionaryController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Dictionary API v1 — Proxy Routes
|--------------------------------------------------------------------------
|
| Proxy tới dict.minhqnd.com/api/v1
| Xem tài liệu: Tai-lieu-API-tu-dien.docx
|
*/
Route::prefix('v1')->group(function () {
    // Tra cứu từ — lookup
    Route::get('/lookup', [DictionaryController::class, 'lookup']);

    // Gợi ý từ — suggest
    Route::get('/suggest', [DictionaryController::class, 'suggest']);

    // Phát âm — TTS
    Route::get('/tts', [DictionaryController::class, 'tts']);

    // Import từ vựng từ Memrise / nguồn ngoài
    Route::post('/import-words', [DictionaryController::class, 'importBatch'])->middleware(['auth:sanctum', 'can:import-dictionary']);
});
