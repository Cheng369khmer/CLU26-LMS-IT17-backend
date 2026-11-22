<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Category;
use App\Services\BookCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BookManagementController extends Controller
{
    public function __construct(private readonly BookCatalogService $catalogService)
    {
    }

    /**
     * GET /api/staff/books
     * ទាញបញ្ជីសៀវភៅ និងប្រភេទសៀវភៅសម្រាប់ Admin និង Librarian
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');

        $query = Book::query()->orderByDesc('id');

        if (Schema::hasTable('categories')) {
            $query->with('category');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if (!empty($categoryId) && is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        $books = $query->paginate(15);
        $categories = Category::listForDropdown();

        return response()->json([
            'success' => true,
            'message' => 'Books inventory retrieved.',
            'data' => [
                'books' => BookResource::collection($books)->response()->getData(true),
                'categories' => $categories,
            ],
        ]);
    }

    /**
     * POST /api/staff/books
     * បង្កើតសៀវភៅថ្មីចូល MySQL + កត់ត្រា Audit Log
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->catalogService->createBook(
            $request->validated(),
            $request->file('cover_image'),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Book created successfully.',
            'data' => new BookResource($book),
        ], 201);
    }

    /**
     * GET /api/staff/books/{book}
     * បង្ហាញព័ត៌មានលម្អិតរបស់សៀវភៅមួយក្បាល
     */
    public function show(Book $book): JsonResponse
    {
        if (Schema::hasTable('categories')) {
            $book->load('category');
        }

        return response()->json([
            'success' => true,
            'message' => 'Book details retrieved.',
            'data' => new BookResource($book),
        ]);
    }

    /**
     * PUT/PATCH /api/staff/books/{book}
     * កែប្រែព័ត៌មានសៀវភៅ + ប្តូររូបគម្រប + កត់ត្រា Audit Log
     */
    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $updated = $this->catalogService->updateBook(
            $book,
            $request->validated(),
            $request->file('cover_image'),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully.',
            'data' => new BookResource($updated),
        ]);
    }

    /**
     * DELETE /api/staff/books/{book}
     * លុបសៀវភៅ (ការពារមិនឱ្យលុបប្រសិនបើកំពុងមាននិស្សិតខ្ចី ឬកក់) + កត់ត្រា Audit Log
     */
    public function destroy(Request $request, Book $book): JsonResponse
    {
        try {
            $this->catalogService->deleteBook($book, $request->user()->id);

            return response()->json([
                'success' => true,
                'message' => 'Book deleted successfully.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/staff/categories
     * អនុញ្ញាតឱ្យ Admin និង Librarian បង្កើតប្រភេទសៀវភៅថ្មី
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_km' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $category = $this->catalogService->createCategory(
                $validated,
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully.',
                'data' => $category,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}