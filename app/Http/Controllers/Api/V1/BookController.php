<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreApiBookRequest;
use App\Http\Requests\Api\V1\UpdateApiBookRequest;
use App\Http\Resources\Api\V1\BookDetailResource;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class BookController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Book::query()
            ->with('genres')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('genre_id')) {
            $genreId = $request->input('genre_id');
            $query->whereHas('genres', function ($q) use ($genreId) {
                $q->where('genres.id', $genreId);
            });
        }

        $perPage = $request->input('per_page', 10);
        $books = $query->latest()->paginate($perPage);

        return BookResource::collection($books);
    }

    public function store(StoreApiBookRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $book = $user->books()->create($request->safe()->except('genres'));

        if ($request->has('genres')) {
            $book->genres()->attach($request->input('genres'));
        }

        $book->load('genres');

        return (new BookDetailResource($book))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Book $book): BookDetailResource
    {
        $book->load(['genres', 'reviews.user']);

        return new BookDetailResource($book);
    }

    public function update(UpdateApiBookRequest $request, Book $book): BookDetailResource
    {
        $this->authorize('update', $book);

        $book->update($request->safe()->except('genres'));

        if ($request->has('genres')) {
            $book->genres()->sync($request->input('genres'));
        }

        $book->load(['genres', 'reviews.user']);

        return new BookDetailResource($book);
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return response()->json([
            'message' => '書籍および関連データを正常に削除しました。',
        ], Response::HTTP_OK);
    }
}
