<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_reports(): void
    {
        $response = $this->get(route('reports.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_empty_reading_report(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertViewHas('stats', function (array $stats): bool {
            return $stats['summary']['total_reviews'] === 0
                && $stats['summary']['books_read'] === 0
                && (float) $stats['summary']['average_rating'] === 0.0
                && $stats['rating_distribution']->values()->all() === [0, 0, 0, 0, 0]
                && $stats['top_rated_books']->isEmpty()
                && $stats['genre_ratings']->isEmpty();
        });
    }

    public function test_authenticated_user_sees_accurate_aggregations_for_own_data(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $genreA = Genre::factory()->create(['name' => '技術書']);
        $genreB = Genre::factory()->create(['name' => '小説']);

        $book1 = Book::factory()->create(['title' => '書籍1']);
        $book2 = Book::factory()->create(['title' => '書籍2']);
        $book3 = Book::factory()->create(['title' => '書籍3']);
        $bookOther = Book::factory()->create(['title' => '他人の書籍']);

        $book1->genres()->attach($genreA->id);
        $book2->genres()->attach([$genreA->id, $genreB->id]);
        $book3->genres()->attach($genreB->id);
        $bookOther->genres()->attach($genreA->id);

        // 自分のレビュー（星5、星4、星3）
        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'rating' => 5,
        ]);
        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'rating' => 4,
        ]);
        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book3->id,
            'rating' => 3,
        ]);

        // 他人のレビューは集計対象外
        Review::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $bookOther->id,
            'rating' => 1,
        ]);

        // 完了済みの読書計画（同一書籍の重複はユニークカウント）
        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'status' => ReadingPlanStatus::Completed,
        ]);
        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'status' => ReadingPlanStatus::Completed,
        ]);
        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'status' => ReadingPlanStatus::Completed,
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertViewHas('stats', function (array $stats) use ($book1, $book2, $genreA, $genreB): bool {
            $topBookIds = collect($stats['top_rated_books'])->pluck('id')->all();
            $topGenreIds = collect($stats['genre_ratings'])->pluck('id')->all();

            return $stats['summary']['total_reviews'] === 3
                && $stats['summary']['books_read'] === 2
                && round((float) $stats['summary']['average_rating'], 2) === 4.0
                && $stats['rating_distribution']->values()->all() === [0, 0, 1, 1, 1]
                && $topBookIds === [$book1->id, $book2->id]
                && $topGenreIds === [$genreA->id, $genreB->id];
        });
    }
}
