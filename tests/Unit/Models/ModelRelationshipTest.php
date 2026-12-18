<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    /**
     * User モデルのリレーションを検証
     * (books, reviews, favoriteBooks, likedReviews)
     */
    public function test_user_relationships(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        // お気に入り書籍・いいねレビューを紐付け
        $user->favoriteBooks()->attach($book->id);
        $user->likedReviews()->attach($review->id);

        $this->assertTrue($user->books->contains($book));
        $this->assertTrue($user->reviews->contains($review));
        $this->assertTrue($user->favoriteBooks->contains($book));
        $this->assertTrue($user->likedReviews->contains($review));
    }

    /**
     * Book モデルのリレーションとアクセサを検証
     * (user, reviews, genres, favoritedByUsers, getPublishedDateAttribute)
     */
    public function test_book_relationships_and_accessors(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
            'published_date' => '2026-11-25',
        ]);
        $genre = Genre::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $book->genres()->attach($genre->id);
        $book->favoritedByUsers()->attach($user->id);

        $this->assertInstanceOf(User::class, $book->user);
        $this->assertEquals($user->id, $book->user->id);
        $this->assertTrue($book->reviews->contains($review));
        $this->assertTrue($book->genres->contains($genre));
        $this->assertTrue($book->favoritedByUsers->contains($user));
        $this->assertInstanceOf(Carbon::class, $book->published_date);
        $this->assertSame('2026-11-25', $book->published_date->format('Y-m-d'));
    }

    /**
     * Genre モデルのリレーションを検証
     * (books)
     */
    public function test_genre_relationships(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();

        $genre->books()->attach($book->id);

        $this->assertTrue($genre->books->contains($book));
    }

    /**
     * Review モデルのリレーションを検証
     * (user, book, likedByUsers)
     */
    public function test_review_relationships(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $review->likedByUsers()->attach($user->id);

        $this->assertInstanceOf(User::class, $review->user);
        $this->assertEquals($user->id, $review->user->id);
        $this->assertInstanceOf(Book::class, $review->book);
        $this->assertEquals($book->id, $review->book->id);
        $this->assertTrue($review->likedByUsers->contains($user));
    }

    public function test_reading_plan_relationships(): void
    {
        $plan = \App\Models\ReadingPlan::factory()->create();

        $this->assertInstanceOf(\App\Models\User::class, $plan->user);
        $this->assertInstanceOf(\App\Models\Book::class, $plan->book);
    }
}
