<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $books = Book::all();

        // ユーザーまたは書籍が存在しない場合は処理をスキップ
        if ($users->isEmpty() || $books->isEmpty()) {
            return;
        }

        foreach ($users as $index => $user) {
            // 各ユーザーに 3〜5 冊を配分（3, 4, 5, 3, 4... のように可変）
            $favoriteCount = [3, 4, 5][$index % 3];

            // ランダムに書籍を取得（重複しないようにランダムにピックアップ）
            $randomBookIds = $books->random(min($favoriteCount, $books->count()))->pluck('id')->toArray();

            // 指定の syncWithoutDetaching を使用してお気に入り登録
            $user->favoriteBooks()->syncWithoutDetaching($randomBookIds);
        }
    }
}
