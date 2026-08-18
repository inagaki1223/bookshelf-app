<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/books', function () {
        $genres = collect([
            (object) ['id' => 1, 'name' => 'プログラミング・IT'],
            (object) ['id' => 2, 'name' => '小説・文学'],
            (object) ['id' => 3, 'name' => 'ビジネス・実用書'],
        ]);

        return view('books.index', compact('genres'));
    })->name('books.index');

    Route::get('/books/create', fn() => '本登録画面（準備中）')->name('books.create');

    Route::get('/tasks', fn() => 'タスク一覧（準備中）')->name('tasks.index');
    Route::get('/categories', fn() => 'カテゴリー一覧（準備中）')->name('categories.index');
});
