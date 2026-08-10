<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn() => 'ログイン成功！ダッシュボード画面（仮）')->name('dashboard');
    Route::get('/tasks', fn() => 'タスク一覧（準備中）')->name('tasks.index');
    Route::get('/categories', fn() => 'カテゴリー一覧（準備中）')->name('categories.index');
});
