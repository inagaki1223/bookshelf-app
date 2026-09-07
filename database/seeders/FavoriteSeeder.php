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
        $favoriteData = [
            [
                'user_email' => 'yamada@example.com',
                'book_isbn' => '978-4-00-000001-1',
            ],
            [
                'user_email' => 'yamada@example.com',
                'book_isbn' => '978-4-00-000002-8',
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn' => '978-4-00-000001-1',
            ],
        ];

        foreach ($favoriteData as $data) {
            $user = User::where('email', $data['user_email'])->first();
            $book = Book::where('isbn', $data['book_isbn'])->first();

            if (!$user || !$book) {
                continue;
            }
            $user->favoriteBooks()->syncWithoutDetaching([$book->id]);
        }
    }
}
