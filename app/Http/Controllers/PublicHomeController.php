<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Category;
use App\Services\LibraryServiceManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PublicHomeController extends Controller
{
    /**
     * GET /api/home/index និង GET /api/public/home-data
     * ទាញទិន្នន័យសាធារណៈ៖ ស្ថិតិ, ប្រភេទសៀវភៅ, បញ្ជីសៀវភៅថ្មីៗ និងការកំណត់បណ្ណាល័យ
     */
    public function index(Request $request, LibraryServiceManagementService $serviceManager): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');

        $booksQuery = Book::query()->orderByDesc('id');

        if (Schema::hasTable('categories')) {
            $booksQuery->with('category');
        }

        if ($search !== '') {
            $this->applySearch($booksQuery, $search);
        }

        if (!empty($categoryId) && is_numeric($categoryId)) {
            $booksQuery->where('category_id', (int) $categoryId);
        }

        $books = $booksQuery->paginate(12);
        $bookItems = BookResource::collection($books)->response()->getData(true);
        $categories = Category::listForDropdown();

        // រកឈ្មោះ Column ស្តុកពិតប្រាកដក្នុងតារាង books ដើម្បីកុំឱ្យ Error
        $bookCols = Schema::hasTable('books') ? Schema::getColumnListing('books') : [];
        $availCol = collect(['available_copies', 'available_qty', 'available', 'available_stock'])
            ->first(fn ($c) => in_array($c, $bookCols, true));

        // ការកំណត់ពិតពីតារាង `settings` (ម៉ោងធ្វើការ, ច្បាប់ខ្ចី-សង) តាមរយៈ Service តែមួយ
        $settings = $serviceManager->getServicePageData(true)['settings'];

        $totalBooks = Schema::hasTable('books') ? Book::count() : 0;
        $availableBooks = ($availCol && Schema::hasTable('books')) ? (int) Book::sum($availCol) : 0;
        $totalCategories = Schema::hasTable('categories') ? Category::count() : 0;
        $activeMembers = Schema::hasTable('users') ? DB::table('users')->where('role_id', 3)->count() : 0;

        $stats = [
            'total_books' => $totalBooks,
            'available_books' => $availableBooks,
            'total_categories' => $totalCategories,
            'total_members' => $activeMembers,
            'active_members' => $activeMembers,
            'new_arrivals' => $totalBooks,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Public library catalog loaded.',
            'stats' => $stats,
            'categories' => $categories,
            'featured_books' => $bookItems['data'] ?? [],
            'data' => [
                'stats' => $stats,
                'categories' => $categories,
                'featured_books' => $bookItems['data'] ?? [],
                'books' => $bookItems,
                'settings' => $settings,
            ],
        ]);
    }

    /**
     * GET /api/books, /api/physical-books, /api/digital-books
     * ទាញបញ្ជីសៀវភៅទាំងអស់ជាមួយការស្វែងរក ច្រោះតាមប្រភេទ និងតម្រៀប
     */
    public function books(Request $request): JsonResponse
    {
        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $categoryId = $request->query('category_id') ?? $request->query('category');
        $availability = trim((string) $request->query('availability', ''));
        $sort = trim((string) $request->query('sort', 'newest'));
        $type = trim((string) $request->query('type', ''));

        $bookCols = Schema::hasTable('books') ? Schema::getColumnListing('books') : [];
        $availCol = collect(['available_copies', 'available_qty', 'available', 'available_stock'])
            ->first(fn ($c) => in_array($c, $bookCols, true));
        $typeCol = collect(['book_type', 'type', 'format', 'media_type'])
            ->first(fn ($c) => in_array($c, $bookCols, true));

        $query = Book::query();

        if (Schema::hasTable('categories')) {
            $query->with('category');
        }

        // ច្រោះប្រភេទ Physical vs Digital តាមគោលការណ៍ Zero-Demo
        if ($type !== '' || $request->is('api/digital-books')) {
            $targetType = $request->is('api/digital-books') ? 'digital' : $type;
            if ($typeCol) {
                $query->where($typeCol, $targetType);
            } elseif ($targetType === 'digital') {
                $categories = Category::listForDropdown();
                return response()->json([
                    'success' => true,
                    'message' => 'No digital books available yet.',
                    'books' => [],
                    'categories' => $categories,
                    'data' => [
                        'books' => [],
                        'data' => [],
                        'categories' => $categories,
                    ],
                ]);
            }
        }

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        if (!empty($categoryId) && is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($availCol && $availability === 'available') {
            $query->where($availCol, '>', 0);
        } elseif ($availCol && ($availability === 'borrowed' || $availability === 'unavailable')) {
            $query->where($availCol, '<=', 0);
        }

        match ($sort) {
            'oldest' => $query->orderBy('id', 'asc'),
            'title', 'title_asc' => $query->orderBy('title', 'asc'),
            'title_desc' => $query->orderBy('title', 'desc'),
            'author' => in_array('author', $bookCols, true)
                ? $query->orderBy('author', 'asc')
                : $query->orderBy('title', 'asc'),
            default => $query->orderBy('id', 'desc'),
        };

        $books = $query->paginate(12);
        $bookItems = BookResource::collection($books)->response()->getData(true);
        $categories = Category::listForDropdown();

        return response()->json([
            'success' => true,
            'message' => 'Books catalog retrieved.',
            'books' => $bookItems['data'] ?? [],
            'categories' => $categories,
            'meta' => $bookItems['meta'] ?? null,
            'data' => [
                'books' => $bookItems['data'] ?? [],
                'data' => $bookItems['data'] ?? [],
                'categories' => $categories,
                'meta' => $bookItems['meta'] ?? null,
            ],
        ]);
    }

    /**
     * GET /api/digital-books
     * បញ្ជីសៀវភៅឌីជីថលពីតារាង digital_books (មិនបង្ហាញ file_url)
     */
    public function digitalBooks(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $books = DB::table('digital_books')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->get(['id', 'title', 'cover_url', 'file_type', 'access_level']);

        return response()->json([
            'success' => true,
            'books' => $books,
            'categories' => Category::listForDropdown(),
        ]);
    }

    /** បង្ហាញ PDF សម្រាប់អានប៉ុណ្ណោះ ។ សៀវភៅ members ត្រូវ login */
    public function viewDigitalBook(int $id)
    {
        $book = DB::table('digital_books')->where('id', $id)->first();
        abort_unless($book && $book->file_type === 'pdf', 404, 'File not found.');
        abort_if($book->access_level !== 'public' && !auth('sanctum')->check(), 401, 'Please log in.');

        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($book->file_url), 404, 'File not found.');

        return response($disk->get($book->file_url), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * GET /api/categories និង GET /api/public/categories
     * ទាញបញ្ជីប្រភេទសៀវភៅទាំងអស់ និងចំនួនសៀវភៅក្នុងប្រភេទនីមួយៗពី MySQL
     */
    public function categories(): JsonResponse
    {
        if (!Schema::hasTable('categories')) {
            return response()->json([
                'success' => true,
                'message' => 'Categories retrieved.',
                'categories' => [],
                'data' => [],
            ]);
        }

        // រាប់ចំនួនសៀវភៅតាម category_id ពីតារាង books ដោយផ្ទាល់
        $bookCounts = [];
        if (Schema::hasTable('books') && Schema::hasColumn('books', 'category_id')) {
            $bookCounts = DB::table('books')
                ->select('category_id', DB::raw('COUNT(*) as total'))
                ->whereNotNull('category_id')
                ->groupBy('category_id')
                ->pluck('total', 'category_id')
                ->all();
        }

        $items = Category::query()
            ->orderByDesc('id')
            ->get()
            ->map(function (Category $cat) use ($bookCounts) {
                $attrs = $cat->getAttributes();
                $defaultName = $cat->display_name
                    ?? $attrs['name']
                    ?? $attrs['category_name']
                    ?? $attrs['name_en']
                    ?? ('Category #' . $cat->id);

                return [
                    'id' => (int) $cat->id,
                    'name' => $defaultName,
                    'name_en' => $attrs['name_en'] ?? $defaultName,
                    'name_km' => $attrs['name_km'] ?? $defaultName,
                    'slug' => $attrs['slug'] ?? ('category-' . $cat->id),
                    'description' => $attrs['description'] ?? null,
                    'books_count' => (int) ($bookCounts[$cat->id] ?? 0),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Categories retrieved.',
            'categories' => $items,
            'data' => $items,
        ]);
    }

    /**
     * GET /api/home/books/{id} និង GET /api/books/{id}
     * បង្ហាញព័ត៌មានលម្អិតរបស់សៀវភៅមួយក្បាលសម្រាប់សាធារណជន
     */
    public function show(int $id): JsonResponse
    {
        $query = Book::query();
        if (Schema::hasTable('categories')) {
            $query->with('category');
        }

        $book = $query->find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book details retrieved.',
            'data' => new BookResource($book),
        ]);
    }

    /**
     * ស្វែងរកតាម title / ISBN និង author ។ ប្រើ Column `author` តែពេលមានក្នុងតារាង books,
     * បើមិនមាន (ដូច lms_a2 ដែលប្រើ authors + book_authors) នឹងស្វែងរកតាមតារាងទាំងនោះជំនួស។
     */
    private function applySearch(Builder $query, string $search): void
    {
        $cols = Schema::hasTable('books') ? Schema::getColumnListing('books') : [];

        $query->where(function ($q) use ($search, $cols) {
            $q->where('title', 'like', "%{$search}%");

            if (in_array('isbn', $cols, true)) {
                $q->orWhere('isbn', 'like', "%{$search}%");
            }

            if (in_array('author', $cols, true)) {
                $q->orWhere('author', 'like', "%{$search}%");
            } elseif (Schema::hasTable('book_authors') && Schema::hasTable('authors')) {
                $q->orWhereExists(function ($sub) use ($search) {
                    $sub->select(DB::raw(1))
                        ->from('book_authors')
                        ->join('authors', 'authors.id', '=', 'book_authors.author_id')
                        ->whereColumn('book_authors.book_id', 'books.id')
                        ->where('authors.name', 'like', "%{$search}%");
                });
            }
        });
    }

    /**
     * GET /api/public/library-info
     * ទាញទិន្នន័យ Dynamic សម្រាប់ទំព័រ Service (/service) ពី MySQL
     */
    public function libraryInfo(\App\Services\LibraryServiceManagementService $serviceManager): JsonResponse
    {
        $payload = $serviceManager->getServicePageData(true);

        return response()->json([
            'success' => true,
            'message' => 'Public library services loaded.',
            'services' => $payload['services'],
            'faqs' => $payload['faqs'],
            'settings' => $payload['settings'],
            'data' => $payload,
        ]);
    }
}