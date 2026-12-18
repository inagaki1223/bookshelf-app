<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanctumAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_create_update_or_delete_books(): void
    {
        $book = Book::factory()->create();

        $this->postJson('/api/v1/books', [
            'title' => '未認証登録テスト',
            'author' => '著者名',
        ])->assertUnauthorized();

        $this->putJson("/api/v1/books/{$book->id}", [
            'title' => '未認証更新テスト',
            'author' => '著者名',
        ])->assertUnauthorized();

        $this->deleteJson("/api/v1/books/{$book->id}")
            ->assertUnauthorized();
    }

    public function test_owner_can_create_update_and_delete_book_with_sanctum_token(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        // 作成（201 Created + genres attach）
        $createResponse = $this->withToken($token)
            ->postJson('/api/v1/books', [
                'title' => 'Sanctum 作成書籍',
                'author' => 'テスト著者',
                'genres' => [$genre->id],
            ]);

        $createResponse->assertCreated();
        $bookId = $createResponse->json('data.id');

        $this->assertDatabaseHas('books', [
            'id' => $bookId,
            'user_id' => $user->id,
            'title' => 'Sanctum 作成書籍',
        ]);

        // 更新（200 OK）
        $this->withToken($token)
            ->putJson("/api/v1/books/{$bookId}", [
                'title' => 'Sanctum 更新書籍',
                'author' => 'テスト著者',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Sanctum 更新書籍');

        // 削除（200 OK）
        $this->withToken($token)
            ->deleteJson("/api/v1/books/{$bookId}")
            ->assertOk();

        $this->assertDatabaseMissing('books', [
            'id' => $bookId,
        ]);
    }

    public function test_non_owner_cannot_update_or_delete_book_with_sanctum_token(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $otherToken = $otherUser->createToken('other-token')->plainTextToken;

        $this->withToken($otherToken)
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => '他人による更新試行',
                'author' => $book->author,
            ])
            ->assertForbidden();

        $this->withToken($otherToken)
            ->deleteJson("/api/v1/books/{$book->id}")
            ->assertForbidden();
    }

    public function test_revoked_or_invalid_token_returns_401(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $newAccessToken = $user->createToken('temp-token');
        $plainTextToken = $newAccessToken->plainTextToken;

        // トークン削除前は有効
        $this->withToken($plainTextToken)
            ->postJson('/api/v1/books', [
                'title' => '有効トークン書籍',
                'author' => 'テスト著者',
                'genres' => [$genre->id],
            ])
            ->assertCreated();

        // トークン削除（失効）と認証ガードのキャッシュクリア
        $user->tokens()->delete();
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $newAccessToken->accessToken->id,
        ]);
        $this->app['auth']->forgetGuards();

        $this->withToken($plainTextToken)
            ->postJson('/api/v1/books', [
                'title' => '失効トークン書籍',
                'author' => 'テスト著者',
                'genres' => [$genre->id],
            ])
            ->assertUnauthorized();

        $this->withToken('invalid-token')
            ->postJson('/api/v1/books', [
                'title' => '不正トークン書籍',
                'author' => 'テスト著者',
                'genres' => [$genre->id],
            ])
            ->assertUnauthorized();
    }
}
