<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_view_book_create_and_edit_pages(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('books.create'))->assertStatus(200);
        $this->actingAs($user)->get(route('books.edit', $book))->assertStatus(200);
    }

    public function test_users_can_store_a_book_with_genres(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($user)->post(route('books.store'), [
            'title' => 'テスト書籍タイトル',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2026-01-15',
            'genres' => $genres->pluck('id')->toArray(),
            'image_url' => 'https://example.com/cover.jpg',
            'description' => '書籍の概要説明です。',
        ]);

        $response->assertRedirect(route('books.index'));
        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍タイトル',
            'isbn' => '9784000000001',
        ]);

        $book = Book::where('isbn', '9784000000001')->first();
        $this->assertCount(2, $book->genres);
    }

    public function test_book_validation_fails_with_invalid_input(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('books.store'), [
            'title' => '',
            'author' => '',
            'genres' => [],
        ]);

        $response->assertSessionHasErrors(['title', 'author', 'genres']);
    }

    public function test_owner_can_update_and_delete_book(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);

        // 更新
        $updateResponse = $this->actingAs($user)->put(route('books.update', $book), [
            'title' => '更新後のタイトル',
            'author' => '更新後の著者',
            'isbn' => $book->isbn,
            'published_date' => '2026-02-01',
            'genres' => [$genre->id],
            'description' => '更新後の説明',
        ]);

        $updateResponse->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
        ]);

        // 削除
        $deleteResponse = $this->actingAs($user)->delete(route('books.destroy', $book));
        $deleteResponse->assertRedirect(route('books.index'));
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_other_user_cannot_edit_update_or_delete_book(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherUser)->get(route('books.edit', $book))->assertStatus(403);

        $this->actingAs($otherUser)->put(route('books.update', $book), [
            'title' => '不正更新',
            'author' => '不正著者',
            'genres' => [$genre->id],
        ])->assertStatus(403);

        $this->actingAs($otherUser)->delete(route('books.destroy', $book))->assertStatus(403);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
