<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('books.index');
});

// ランキング表示（ゲストアクセス可能）
Route::get('/ranking', RankingController::class)->name('ranking.index');

// ISBN検索
Route::get('/books/isbn/{isbn}', [BookController::class, 'searchByIsbn'])->name('books.isbn');

Route::middleware(['auth'])->group(function () {
    // ジャンル管理機能（全アクション認証必須）
    Route::resource('genres', GenreController::class);

    // 書籍管理機能
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // レビュー機能 (CRUD)
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // お気に入り機能（本実装）
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{book}/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    // レビューいいねトグル（本実装）
    Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])->name('reviews.like');
});

// 公開ルート（閲覧用）
Route::resource('books', BookController::class)->only(['index', 'show']);

//ダミールート
Route::middleware('auth')->group(function () {
    Route::get('/reading-plans', fn() => 'reading-plans index')->name('reading-plans.index');
    Route::get('/reading-plans/create', fn() => 'reading-plans create')->name('reading-plans.create');
    Route::post('/reading-plans', fn() => redirect()->route('reading-plans.index'))->name('reading-plans.store');
    Route::get('/notifications', fn() => 'notifications index')->name('notifications.index');
    Route::get('/reports', fn() => 'reports index')->name('reports.index');
});
