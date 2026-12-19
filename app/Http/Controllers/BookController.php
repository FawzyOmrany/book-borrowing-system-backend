<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response ; 
use App\Models\Book ; 
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function store (Request $request ) {
        $fields = $request->validate([
            'title'=>'required|string|min:3|max:255|unique:books,title' , 
            'category_id'=>  'required|integer|exists:categories,id' , 
            'author'=>'required|string|min:3|max:255',
            'pages'=>'required|integer|min:1' ,
            'available_quantity' => 'required|integer|min:0' , 
            'price' => 'required|numeric|min:0' , 
            'borrow_days' => 'required|integer|min:1|max:30' , 
            'description' => 'required|string' , 
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048' , 
        ]) ; 

        $imagePath = $request->file('image')->store('booksImages' , 'public') ; 

        $book = Book::create([
            'title' => $fields['title'] , 
            'category_id' => $fields['category_id'] , 
            'author' =>$fields['author'] , 
            'pages'=> $fields['pages'] , 
            'available_quantity' => $fields['available_quantity'] , 
            'price' => $fields['price'] , 
            'borrow_days' => $fields['borrow_days'] , 
            'description' => $fields['description'] , 
            'image' => $imagePath , 
            ]) ; 


        return response()->json([
            'message' => 'Book created successfully',
            'data' => [
                'book' => $this->formatBook($book , $request ) ,
            ],
        ], 201);

    }

        public function update(Request $request, int $id )
        {
            $book = Book::findOrFail($id); 
            $fields = $request->validate([
                'title' => [
                    'sometimes',
                    'required',
                    'string',
                    'min:3',
                    'max:255',
                    Rule::unique('books', 'title')->ignore($book->id),
                ],
                'category_id' => ['sometimes', 'required', 'integer', Rule::exists('categories', 'id')],
                'author' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
                'pages' => ['sometimes', 'required', 'integer', 'min:1'],
                'available_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
                'price' => ['sometimes', 'required', 'numeric', 'min:0'],
                'borrow_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:30'],
                'description' => ['sometimes', 'required', 'string'],
                'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ]);
            
            if ($request->hasFile('image')) {
                if ($book->image) {
                    Storage::disk('public')->delete($book->image);
                }

                $fields['image'] = $request->file('image')->store('booksImages', 'public');
            }

            $book->update($fields);

            return response()->json([
                'message' => 'Book updated successfully',
                'data' => [
                    'book'=> $this->formatBook($book , $request) , 
                ],
            ], 200);
        }

        public function index(Request $request){
            
        $query = Book::query()->with('category');

        // Optional search by title or author
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        // Optional filter by valid positive integer category_id only
        if ($request->has('category_id') && $request->input('category_id') !== null && $request->input('category_id') !== '') {
            $categoryId = filter_var($request->input('category_id'), FILTER_VALIDATE_INT);

            if ($categoryId === false || $categoryId <= 0) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('category_id', $categoryId);
            }
        }

        // Batch size (default 10, clamped to 1..50 so clients can't dump the whole DB)
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $books = $query->latest()
            ->paginate($perPage)
            ->through(function (Book $book) use ($request) {
                return $this->formatBook($book, $request);
            });

        return response()->json([
            'message' => 'Books retrieved successfully',
            'data' => [
                'books' => $books->items(),
                'pagination' => [
                    'current_page' => $books->currentPage(),
                    'per_page'     => $books->perPage(),
                    'total'        => $books->total(),
                    'last_page'    => $books->lastPage(),
                    'has_more'     => $books->hasMorePages(),
                ],
            ],
        ], 200);
    }

    public function show(Request $request, int $id ){
        $book = Book::findOrFail($id) ; 
        $book->load('category');

        return response()->json([
            'message' => 'Book retrieved successfully',
            'data' => [
                'book' => $this->formatBook($book, $request),
            ],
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
