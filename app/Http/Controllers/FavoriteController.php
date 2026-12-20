<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller{

    public function index(Request $request){

        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $favorites = Favorite::query()
            ->where('user_id', $request->user()->id)
            ->with('book.category')
            ->latest()
            ->paginate($perPage);

        $books = $favorites->getCollection()
            ->filter(fn (Favorite $favorite) => $favorite->book !== null)
            ->map(fn (Favorite $favorite) => $this->formatBook($favorite->book, $request))
            ->values();

        return response()->json([
            'message' => 'Favorites retrieved successfully',
            'data' => [
                'books' => $books,
                'pagination' => [
                    'current_page'=> $favorites->currentPage(),
                    'per_page'=> $favorites->perPage(),
                    'total'=> $favorites->total(),
                    'last_page'=> $favorites->lastPage(),
                    'has_more'=> $favorites->hasMorePages(),
                ],
            ],
        ], 200);
    }

    public function store(Request $request){

        $fields = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $userId = $request->user()->id;
        $bookId = $fields['book_id'];

        $favorite = Favorite::firstOrCreate([
            'user_id' => $userId,
            'book_id' => $bookId,
        ]);

        $favorite->load('book.category');

        return response()->json([
            'message' => $favorite->wasRecentlyCreated
                ? 'Book added to favorites successfully'
                : 'Book is already in favorites',
            'data' => [
                'favorite_id' => $favorite->id,
                'book' => $this->formatBook($favorite->book, $request),
            ],
        ], $favorite->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, int $bookId){

        $deleted = Favorite::query()
            ->where('user_id', $request->user()->id)
            ->where('book_id', $bookId)
            ->delete();

        if ($deleted === 0) {
            return response()->json([
                'message' => 'Favorite not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Book removed from favorites successfully',
        ], 200);
    }

    private function formatBook(Book $book, Request $request): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'category_id' => $book->category_id,
            'category_name' => $book->category?->name,
            'author' => $book->author,
            'pages' => $book->pages,
            'available_quantity' => $book->available_quantity,
            'price' => $book->price,
            'borrow_days' => $book->borrow_days,
            'description' => $book->description,
            'image_url' => $book->image
                ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($book->image, '/')
                : null,
            'created_at' => $book->created_at?->toIso8601String(),
        ];
    }
}