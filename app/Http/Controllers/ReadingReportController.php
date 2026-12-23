<?php

namespace App\Http\Controllers;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReadingReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        /** @var Collection<int, Review> $reviews */
        $reviews = Review::with('book.genres')
            ->where('user_id', $user->id)
            ->get();

        $completedBookIds = ReadingPlan::query()
            ->where('user_id', $user->id)
            ->where('status', ReadingPlanStatus::Completed)
            ->pluck('book_id')
            ->unique();

        // 1. 基本サマリー
        $totalReviews = $reviews->count();
        $booksRead = $completedBookIds->count();
        $averageRating = $totalReviews > 0 ? (float) $reviews->avg('rating') : 0.0;

        // 2. 評価分布（1〜5星を 0-indexed の Collection で用意）
        $countsByRating = $reviews->groupBy('rating')->map->count();
        $ratingDistribution = collect(range(1, 5))->map(
            fn (int $rating): int => (int) $countsByRating->get($rating, 0)
        );

        // 3. 高評価書籍 TOP5（4星以上、評価降順・同点は新しいレビュー/ID降順）
        $topRatedBooks = $reviews
            ->filter(fn (Review $review): bool => $review->rating >= 4 && $review->book !== null)
            ->sort(function (Review $a, Review $b): int {
                $ratingCmp = $b->rating <=> $a->rating;
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                return $b->id <=> $a->id;
            })
            ->take(5)
            ->values()
            ->map(fn (Review $review): array => [
                'id' => $review->book->id,
                'title' => $review->book->title,
                'author' => $review->book->author,
                'rating' => $review->rating,
            ]);

        // 4. ジャンル別評価傾向 TOP5（平均評価降順・同点は件数降順）
        $genreRatings = $reviews
            ->filter(fn (Review $review): bool => $review->book !== null)
            ->flatMap(fn (Review $review) => $review->book->genres->map(fn ($genre) => [
                'genre' => $genre,
                'rating' => $review->rating,
            ]))
            ->groupBy(fn (array $item): int => $item['genre']->id)
            ->map(function (Collection $items): array {
                $genre = $items->first()['genre'];

                return [
                    'id' => $genre->id,
                    'name' => $genre->name,
                    'count' => $items->count(),
                    'average_rating' => (float) $items->avg('rating'),
                ];
            })
            ->sort(function (array $a, array $b): int {
                $ratingCmp = $b['average_rating'] <=> $a['average_rating'];
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                return $b['count'] <=> $a['count'];
            })
            ->take(5)
            ->values();

        $stats = [
            'summary' => [
                'total_reviews' => $totalReviews,
                'books_read' => $booksRead,
                'average_rating' => $averageRating,
            ],
            'rating_distribution' => $ratingDistribution,
            'top_rated_books' => $topRatedBooks,
            'genre_ratings' => $genreRatings,
        ];

        return view('reports.index', [
            'stats' => $stats,
        ]);
    }
}
