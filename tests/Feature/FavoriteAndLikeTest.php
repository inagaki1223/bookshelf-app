<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteAndLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_toggle_favorite_and_view_favorites_list(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // お気に入り登録（toggle ON）
        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertRedirect();
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        // お気に入り一覧画面に表示される
        $this->actingAs($user)->get(route('favorites.index'))
            ->assertStatus(200)
            ->assertSee($book->title);

        // お気に入り解除（toggle OFF）
        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertRedirect();
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_users_can_toggle_review_like(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        // いいね登録（toggle ON）
        $this->actingAs($user)->post(route('reviews.like', $review))->assertRedirect();
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);

        // いいね解除（toggle OFF）
        $this->actingAs($user)->post(route('reviews.like', $review))->assertRedirect();
        $this->assertDatabaseMissing('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);
    }
}
