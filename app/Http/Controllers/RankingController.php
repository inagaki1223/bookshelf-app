<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RankingController extends Controller
{
    /**
     * レビュー評価と件数に基づく書籍ランキングを表示する。
     */
    public function __invoke(): View
    {
        /** @var Collection<int, Book> $rankedBooks */
        $rankedBooks = Book::has('reviews')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->limit(10)
            ->get();

        return view('ranking.index', compact('rankedBooks'));
    }
}
