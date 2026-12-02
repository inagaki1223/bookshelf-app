<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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

        $this->getJson('/api/v1/books?keyword=Laravel')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Laravel実践入門');

        $this->getJson('/api/v1/books?genre_id=' . $genre2->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', '銀河鉄道の夜');
    }

    /**
     * POST /api/v1/books - 未認証は 401、認証済みは 201 Created
     */
    public function test_can_create_book_via_api(): void
    {
        $user = User::factory()->create();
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

        // 未認証は 401
        $this->postJson('/api/v1/books', $payload)
            ->assertStatus(401);

        // 認証済みは 201
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'API登録書籍')
            ->assertJsonPath('data.isbn', '9784123456789')
            ->assertJsonCount(2, 'data.genres');

        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'API登録書籍',
            'isbn' => '9784123456789',
        ]);
    }

    /**
     * POST /api/v1/books - バリデーションエラー（422 Unprocessable Entity）
     */
    public function test_create_book_validation_error(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/books', [
            'title' => '',
            'author' => '',
            'genres' => [],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'author', 'genres']);
    }

    public function test_authenticated_user_can_create_book_using_bearer_token(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $payload = [
            'title' => 'Sanctum認証テスト書籍',
            'author' => 'テスト著者',
            'genres' => [$genre->id],
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/books', $payload)
            ->assertStatus(201);
    }

    /**
     * GET /api/v1/books/{book} - 書籍詳細取得（レビュー含む）および 404
     */
    public function test_can_show_book_detail_and_returns_404_when_not_found(): void
    {
        $reviewer = User::factory()->create(['name' => 'レビュアー太郎']);
        $genre = Genre::factory()->create(['name' => '技術書']);
        $book = Book::factory()->create(['title' => '詳細テスト書籍']);
        $book->genres()->attach($genre->id);

        Review::factory()->create([
            'book_id' => $book->id,
            'user_id' => $reviewer->id,
            'rating' => 5,
            'comment' => 'とても分かりやすいです。',
        ]);

        $this->getJson('/api/v1/books/' . $book->id)
            ->assertStatus(200)
            ->assertJsonPath('data.title', '詳細テスト書籍')
            ->assertJsonPath('data.average_rating', 5)
            ->assertJsonPath('data.reviews_count', 1)
            ->assertJsonPath('data.reviews.0.user_name', 'レビュアー太郎');

        $this->getJson('/api/v1/books/999999')
            ->assertStatus(404);
    }

    /**
     * PUT /api/v1/books/{book} - 所有者のみ更新可能（未認証 401 / 他人 403 / バリデーション 422）
     */
    public function test_can_update_book_via_api(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $genre1 = Genre::factory()->create();
        $genre2 = Genre::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $owner->id,
            'title' => '更新前タイトル',
        ]);
        $book->genres()->attach($genre1->id);

        // 未認証は 401
        $this->putJson('/api/v1/books/' . $book->id, [
            'title' => '未認証更新タイトル',
        ])->assertStatus(401);

        // 他ユーザーは 403
        Sanctum::actingAs($otherUser);
        $this->putJson('/api/v1/books/' . $book->id, [
            'title' => '他人更新タイトル',
        ])->assertStatus(403);

        // 所有者は正常更新（200）
        Sanctum::actingAs($owner);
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

        // バリデーションエラー（422）
        $this->putJson('/api/v1/books/' . $book->id, [
            'genres' => [],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['genres']);
    }

    /**
     * DELETE /api/v1/books/{book} - 所有者のみ削除可能（未認証 401 / 他人 403）
     */
    public function test_can_delete_book_via_api(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $owner->id,
        ]);

        // 未認証は 401
        $this->deleteJson('/api/v1/books/' . $book->id)
            ->assertStatus(401);

        // 他ユーザーは 403
        Sanctum::actingAs($otherUser);
        $this->deleteJson('/api/v1/books/' . $book->id)
            ->assertStatus(403);

        // 所有者は正常削除（200）
        Sanctum::actingAs($owner);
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
