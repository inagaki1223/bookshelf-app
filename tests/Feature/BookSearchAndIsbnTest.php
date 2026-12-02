<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookSearchAndIsbnTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_search_books_by_keyword(): void
    {
        Book::factory()->create([
            'title' => 'Laravel実践ガイド',
            'author' => '佐藤一郎',
        ]);
        Book::factory()->create([
            'title' => 'データベース設計入門',
            'author' => '鈴木Laravel次郎',
        ]);
        Book::factory()->create([
            'title' => '料理の基本レシピ',
            'author' => '田中花子',
        ]);

        $response = $this->get('/books?keyword=Laravel');

        $response->assertStatus(200)
            ->assertSee('Laravel実践ガイド')
            ->assertSee('データベース設計入門')
            ->assertDontSee('料理の基本レシピ');
    }

    public function test_can_filter_books_by_genre(): void
    {
        $genreTech = Genre::factory()->create(['name' => '技術書']);
        $genreNovel = Genre::factory()->create(['name' => '小説']);

        $techBook = Book::factory()->create(['title' => 'PHPアーキテクチャ']);
        $techBook->genres()->attach($genreTech->id);

        $novelBook = Book::factory()->create(['title' => '夜の物語']);
        $novelBook->genres()->attach($genreNovel->id);

        $response = $this->get('/books?genre=' . $genreTech->id);

        $response->assertStatus(200)
            ->assertSee('PHPアーキテクチャ')
            ->assertDontSee('夜の物語');
    }

    public function test_can_sort_books_by_latest_oldest_title_and_rating(): void
    {
        $user = User::factory()->create();

        $bookA = Book::factory()->create([
            'title' => 'Bの書籍',
            'created_at' => now()->subDays(3),
        ]);
        $bookB = Book::factory()->create([
            'title' => 'Aの書籍',
            'created_at' => now()->subDays(2),
        ]);
        $bookC = Book::factory()->create([
            'title' => 'Cの書籍',
            'created_at' => now()->subDay(),
        ]);
        $unreviewedBook = Book::factory()->create([
            'title' => 'レビューなし書籍',
            'created_at' => now(),
        ]);

        Review::factory()->create(['book_id' => $bookA->id, 'user_id' => $user->id, 'rating' => 5]);
        Review::factory()->create(['book_id' => $bookB->id, 'user_id' => $user->id, 'rating' => 3]);
        Review::factory()->create(['book_id' => $bookC->id, 'user_id' => $user->id, 'rating' => 4]);

        $this->get('/books')
            ->assertStatus(200)
            ->assertSeeInOrder([
                'レビューなし書籍',
                'Cの書籍',
                'Aの書籍',
                'Bの書籍',
            ]);

        $this->get('/books?sort=oldest')
            ->assertStatus(200)
            ->assertSeeInOrder([
                'Bの書籍',
                'Aの書籍',
                'Cの書籍',
                'レビューなし書籍',
            ]);

        $this->get('/books?sort=title')
            ->assertStatus(200)
            ->assertSeeInOrder([
                'Aの書籍',
                'Bの書籍',
                'Cの書籍',
                'レビューなし書籍',
            ]);

        $this->get('/books?sort=rating')
            ->assertStatus(200)
            ->assertSeeInOrder([
                'Bの書籍',
                'Cの書籍',
                'Aの書籍',
                'レビューなし書籍',
            ]);
    }

    public function test_pagination_preserves_search_genre_and_sort_query_parameters(): void
    {
        $genre = Genre::factory()->create(['name' => '検索ジャンル']);

        for ($i = 1; $i <= 12; $i++) {
            $book = Book::factory()->create([
                'title' => sprintf('対象書籍 %02d', $i),
                'author' => '共通著者',
                'created_at' => now()->subMinutes(20 - $i),
            ]);
            $book->genres()->attach($genre->id);
        }

        $query = [
            'keyword' => '対象書籍',
            'genre' => $genre->id,
            'sort' => 'oldest',
        ];

        $response = $this->get('/books?' . http_build_query($query));

        $response->assertStatus(200);

        $expectedPage2Url = '/books?' . http_build_query($query + ['page' => 2]);
        $this->assertStringContainsString(
            $expectedPage2Url,
            str_replace('&amp;', '&', $response->getContent())
        );

        $this->get($expectedPage2Url)
            ->assertStatus(200)
            ->assertSee('対象書籍 11')
            ->assertSee('対象書籍 12');
    }

    public function test_can_fetch_book_info_by_13_digit_isbn(): void
    {
        $baseUrl = rtrim((string) config('services.google_books.base_url', 'https://www.googleapis.com/books/v1'), '/');

        Http::fake([
            "{$baseUrl}/volumes*" => Http::response([
                'totalItems' => 1,
                'items' => [
                    [
                        'volumeInfo' => [
                            'title' => '吾輩は猫である',
                            'authors' => ['夏目漱石'],
                            'publishedDate' => '2020-04-01',
                            'description' => '猫の視点で描かれた小説。',
                            'imageLinks' => [
                                'thumbnail' => 'http://books.google.com/books/content?id=test&printsec=frontcover&img=1&zoom=1',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/books/isbn/9784101010014');

        $response->assertStatus(200)
            ->assertJson([
                'title' => '吾輩は猫である',
                'author' => '夏目漱石',
                'isbn' => '9784101010014',
                'published_date' => '2020-04-01',
                'description' => '猫の視点で描かれた小説。',
                'image_url' => 'https://books.google.com/books/content?id=test&printsec=frontcover&img=1&zoom=1',
            ]);
    }

    public function test_isbn_search_returns_422_for_invalid_isbn(): void
    {
        $this->getJson('/books/isbn/12345')
            ->assertStatus(422)
            ->assertJsonStructure(['error']);
    }

    public function test_isbn_search_returns_404_when_book_not_found(): void
    {
        $baseUrl = rtrim((string) config('services.google_books.base_url', 'https://www.googleapis.com/books/v1'), '/');

        Http::fake([
            "{$baseUrl}/volumes*" => Http::response([
                'totalItems' => 0,
            ], 200),
        ]);

        $this->getJson('/books/isbn/9784000000000')
            ->assertStatus(404)
            ->assertJsonStructure(['error']);
    }

    public function test_isbn_search_returns_502_when_google_books_api_fails(): void
    {
        $baseUrl = rtrim((string) config('services.google_books.base_url', 'https://www.googleapis.com/books/v1'), '/');

        Http::fake([
            "{$baseUrl}/volumes*" => Http::response([], 500),
        ]);

        $this->getJson('/books/isbn/9784101010014')
            ->assertStatus(502)
            ->assertJsonStructure(['error']);
    }
}
