<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * GET /api/v1/books - 一覧取得およびキーワード・ジャンル検索
     */
    public function test_can_list_and_filter_books(): void
    {
        $genre1 = Genre::factory()->create(['name' => '技術書']);
        $genre2 = Genre::factory()->create(['name' => '小説']);

        $book1 = Book::factory()->create([
            'title' => 'Laravel実践入門',
            'author' => '山田太郎',
        ]);
        $book1->genres()->attach($genre1->id);

        $book2 = Book::factory()->create([
            'title' => '銀河鉄道の夜',
            'author' => '宮沢賢治',
        ]);
        $book2->genres()->attach($genre2->id);

        // 全件取得
        $this->getJson('/api/v1/books')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'author',
                        'isbn',
                        'genres',
                        'average_rating',
                        'reviews_count',
                        'created_at',
                    ],
                ],
                'links',
                'meta',
            ]);

        // キーワード検索
        $this->getJson('/api/v1/books?keyword=Laravel')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Laravel実践入門');

        // ジャンルID絞り込み
        $this->getJson('/api/v1/books?genre_id=' . $genre2->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', '銀河鉄道の夜');
    }

    /**
     * POST /api/v1/books - 書籍新規登録（201 Created）
     */
    public function test_can_create_book_via_api(): void
    {
        // store() 内で user_id => 1 が指定されるため ID=1 のユーザーを作成
        User::factory()->create(['id' => 1]);
        $genres = Genre::factory()->count(2)->create();

        $payload = [
            'title' => 'API登録書籍',
            'author' => 'API著者',
            'isbn' => '9784123456789',
            'genres' => $genres->pluck('id')->toArray(),
            'published_date' => '2026-05-01',
            'description' => 'API経由で登録した書籍です。',
            'image_url' => 'https://example.com/api-book.jpg',
        ];

        $response = $this->postJson('/api/v1/books', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'API登録書籍')
            ->assertJsonPath('data.isbn', '9784123456789')
            ->assertJsonCount(2, 'data.genres');

        $this->assertDatabaseHas('books', [
            'title' => 'API登録書籍',
            'isbn' => '9784123456789',
        ]);
    }

    /**
     * POST /api/v1/books - バリデーションエラー（422 Unprocessable Entity）
     */
    public function test_create_book_validation_error(): void
    {
        $this->postJson('/api/v1/books', [
            'title' => '',
            'author' => '',
            'genres' => [],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'author', 'genres']);
    }

    /**
     * GET /api/v1/books/{book} - 書籍詳細取得（レビュー含む）および 404
     */
    public function test_can_show_book_detail_and_returns_404_when_not_found(): void
    {
        $user = User::factory()->create(['name' => 'レビュアー太郎']);
        $genre = Genre::factory()->create();
        $book = Book::factory()->create(['title' => '詳細テスト書籍']);
        $book->genres()->attach($genre->id);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => '最高の書籍です',
        ]);

        $this->getJson('/api/v1/books/' . $book->id)
            ->assertStatus(200)
            ->assertJsonPath('data.title', '詳細テスト書籍')
            ->assertJsonPath('data.average_rating', 5)
            ->assertJsonPath('data.reviews_count', 1)
            ->assertJsonPath('data.reviews.0.user_name', 'レビュアー太郎');

        // 存在しないIDは 404
        $this->getJson('/api/v1/books/999999')
            ->assertStatus(404);
    }

    /**
     * PUT /api/v1/books/{book} - 書籍更新およびバリデーションエラー
     */
    public function test_can_update_book_via_api(): void
    {
        $genre1 = Genre::factory()->create();
        $genre2 = Genre::factory()->create();
        $book = Book::factory()->create(['title' => '更新前タイトル']);
        $book->genres()->attach($genre1->id);

        // 正常更新
        $this->putJson('/api/v1/books/' . $book->id, [
            'title' => '更新後タイトル',
            'genres' => [$genre2->id],
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.title', '更新後タイトル')
            ->assertJsonPath('data.genres.0.id', $genre2->id);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後タイトル',
        ]);

        // バリデーションエラー（空配列のジャンル）
        $this->putJson('/api/v1/books/' . $book->id, [
            'genres' => [],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['genres']);
    }

    /**
     * DELETE /api/v1/books/{book} - 書籍削除
     */
    public function test_can_delete_book_via_api(): void
    {
        $book = Book::factory()->create();

        $this->deleteJson('/api/v1/books/' . $book->id)
            ->assertStatus(200)
            ->assertJson([
                'message' => '書籍および関連データを正常に削除しました。',
            ]);

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }
}
