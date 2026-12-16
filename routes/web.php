<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReadingPlanController;
use App\Http\Controllers\ReadingReportController;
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

    // 読書計画機能（本実装）
    Route::match(['post', 'patch'], '/reading-plans/{reading_plan}/complete', [ReadingPlanController::class, 'complete'])
        ->name('reading-plans.complete');
    Route::resource('reading-plans', ReadingPlanController::class)
        ->except(['show']);

    // 通知機能（本実装）
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::match(['post', 'patch'], '/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    // マイ読書レポート（本実装）
    Route::get('/reports', [ReadingReportController::class, 'index'])->name('reports.index');
});

// 公開ルート（閲覧用）
Route::resource('books', BookController::class)->only(['index', 'show']);
