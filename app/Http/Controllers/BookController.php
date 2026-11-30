<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * 書籍一覧を表示する。
     */
    public function index(): View
    {
        $books = Book::with(['genres'])->latest()->paginate(10);

        return view('books.index', compact('books'));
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
