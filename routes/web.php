<?php

use App\Http\Controllers\BookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('books.index');
});

// スコープ外機能の仮ルート
Route::get('/ranking', fn() => redirect()->route('books.index'))->name('ranking.index');
Route::get('/genres', fn() => redirect()->route('books.index'))->name('genres.index');
Route::get('/favorites', fn() => redirect()->route('books.index'))->name('favorites.index');

Route::middleware(['auth'])->group(function () {
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // 下は仮ルートです
Route::match(['get', 'post'], '/favorites/{book}/toggle', fn($book) => redirect()->back())->name('favorites.toggle');
    Route::post('/books/{book}/reviews', fn($book) => redirect()->back())->name('reviews.store');
});

Route::resource('books', BookController::class)->only(['index', 'show']);