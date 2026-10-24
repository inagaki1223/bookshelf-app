<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('books.index');
});

// スコープ外機能の仮ルート
Route::get('/ranking', fn() => redirect()->route('books.index'))->name('ranking.index');
Route::get('/genres', fn() => redirect()->route('books.index'))->name('genres.index');
Route::get('/favorites', fn() => redirect()->route('books.index'))->name('favorites.index');

Route::middleware(['auth'])->group(function () {
    // 書籍管理機能
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // レビュー機能 (CRUD)
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // お気に入り用の仮ルート
    Route::match(['get', 'post'], '/favorites/{book}/toggle', fn($book) => redirect()->back())->name('favorites.toggle');
    Route::post('/reviews/{review}/like', fn($review) => redirect()->back())->name('reviews.like');
});

// 公開ルート（閲覧用）
Route::resource('books', BookController::class)->only(['index', 'show']);