<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * 書籍一覧を表示する。
     */
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->input('keyword', ''));
        $genreId = $request->input('genre');
        $sort = (string) $request->input('sort', 'latest');

        $query = Book::query()
            ->with(['genres'])
            ->withAvg('reviews', 'rating');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        if (! empty($genreId)) {
            $query->whereHas('genres', function ($q) use ($genreId) {
                $q->where('genres.id', $genreId);
            });
        }

        match ($sort) {
            'oldest' => $query->oldest(),
            'title' => $query->orderBy('title', 'asc'),
            'rating' => $query->orderByRaw('reviews_avg_rating IS NULL ASC')
                ->orderByDesc('reviews_avg_rating')
                ->latest(),
            default => $query->latest(),
        };

        $books = $query->paginate(10)->withQueryString();
        $genres = Genre::orderBy('name')->get();

        return view('books.index', compact('books', 'genres'));
    }

    /**
     * ISBN（13桁）から Google Books API で書籍情報を取得する。
     */
    public function searchByIsbn(string $isbn): JsonResponse
    {
        $normalizedIsbn = preg_replace('/[^0-9]/', '', $isbn) ?? '';

        if (! preg_match('/^\d{13}$/', $normalizedIsbn)) {
            return response()->json([
                'error' => 'ISBNは13桁の数字で入力してください。',
            ], 422);
        }

        $baseUrl = rtrim((string) config('services.google_books.base_url', 'https://www.googleapis.com/books/v1'), '/');
        $apiKey = config('services.google_books.api_key');

        $query = ['q' => "isbn:{$normalizedIsbn}"];
        if (! empty($apiKey)) {
            $query['key'] = $apiKey;
        }

        try {
            $response = Http::timeout(10)->get("{$baseUrl}/volumes", $query);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Google Books APIとの通信に失敗しました。時間をおいて再度お試しください。',
            ], 502);
        }

        if ($response->failed()) {
            return response()->json([
                'error' => '書籍情報の取得に失敗しました。',
            ], 502);
        }

        $volumeInfo = $response->json('items.0.volumeInfo');
        if (! is_array($volumeInfo)) {
            return response()->json([
                'error' => '該当する書籍が見つかりませんでした。',
            ], 404);
        }

        $authors = $volumeInfo['authors'] ?? [];
        $imageLinks = $volumeInfo['imageLinks'] ?? [];
        $rawImageUrl = $imageLinks['thumbnail'] ?? $imageLinks['smallThumbnail'] ?? null;
        $imageUrl = is_string($rawImageUrl)
            ? preg_replace('/^http:/i', 'https:', $rawImageUrl)
            : null;

        return response()->json([
            'title' => $volumeInfo['title'] ?? '',
            'author' => is_array($authors) ? implode(', ', $authors) : '',
            'isbn' => $normalizedIsbn,
            'published_date' => $volumeInfo['publishedDate'] ?? null,
            'description' => $volumeInfo['description'] ?? '',
            'image_url' => $imageUrl,
        ]);
    }

    /**
     * 書籍登録フォームを表示する。
     */
    public function create(): View
    {
        /** @var Collection<int, Genre> $genres */
        $genres = Genre::all();

        return view('books.create', compact('genres'));
    }

    /**
     * 書籍を登録する。
     */
    public function store(BookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        /** @var Book $book */
        $book = $user->books()->create($validated);

        /** @var Collection<int, int|string> $genreIds */
        $genreIds = collect($validated['genres'] ?? []);
        if ($genreIds->isNotEmpty()) {
            $book->genres()->sync($genreIds->all());
        }

        return redirect()->route('books.index')
            ->with('status', '書籍を登録しました。');
    }

    /**
     * 書籍詳細を表示する。
     */
    public function show(Book $book): View
    {
        $book->load([
            'genres',
            'reviews' => function ($query) {
                $query->latest();
            },
            'reviews.user',
            'reviews.likedByUsers',
        ]);

        return view('books.show', compact('book'));
    }

    /**
     * 書籍編集フォームを表示する。
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        /** @var Collection<int, Genre> $genres */
        $genres = Genre::all();

        return view('books.edit', compact('book', 'genres'));
    }

    /**
     * 書籍情報を更新する。
     */
    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        $validated = $request->validated();

        $book->update($validated);

        /** @var Collection<int, int|string> $genreIds */
        $genreIds = collect($validated['genres'] ?? []);
        if ($genreIds->isNotEmpty()) {
            $book->genres()->sync($genreIds->all());
        }

        return redirect()->route('books.show', $book)
            ->with('status', '書籍情報を更新しました。');
    }

    /**
     * 書籍を削除する。
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()->route('books.index')
            ->with('status', '書籍を削除しました。');
    }
}
