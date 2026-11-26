<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_create_update_and_delete_own_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // 投稿
        $storeResponse = $this->actingAs($user)->post(route('reviews.store', $book), [
            'rating' => 5,
            'comment' => '非常に分かりやすい良書でした。',
        ]);
        $storeResponse->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
        ]);

        $review = Review::where('user_id', $user->id)->first();

        // 編集画面表示
        $this->actingAs($user)->get(route('reviews.edit', $review))->assertStatus(200);

        // 更新
        $updateResponse = $this->actingAs($user)->put(route('reviews.update', $review), [
            'rating' => 4,
            'comment' => '再読して評価を更新しました。',
        ]);
        $updateResponse->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4,
            'comment' => '再読して評価を更新しました。',
        ]);

        // 削除
        $deleteResponse = $this->actingAs($user)->delete(route('reviews.destroy', $review));
        $deleteResponse->assertRedirect(route('books.show', $book));
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_review_validation_fails_with_invalid_rating(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $book), [
            'rating' => 6,
            'comment' => '',
        ])->assertSessionHasErrors(['rating', 'comment']);
    }

    public function test_other_user_cannot_edit_update_or_delete_review(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $author->id]);

        $this->actingAs($otherUser)->get(route('reviews.edit', $review))->assertStatus(403);

        $this->actingAs($otherUser)->put(route('reviews.update', $review), [
            'rating' => 1,
            'comment' => '不正編集',
        ])->assertStatus(403);

        $this->actingAs($otherUser)->delete(route('reviews.destroy', $review))->assertStatus(403);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
