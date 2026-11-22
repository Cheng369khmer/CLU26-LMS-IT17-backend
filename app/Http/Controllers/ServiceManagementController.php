<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\LibraryServiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ServiceManagementController extends Controller
{
    public function __construct(private readonly LibraryServiceManagementService $serviceManager)
    {
    }

    /**
     * GET /api/staff/dashboard
     * ទាញស្ថិតិពិតពី MySQL សម្រាប់ផ្ទាំងគ្រប់គ្រង Admin និង Librarian
     */
    public function dashboardStats(): JsonResponse
    {
        $totalBooks = Schema::hasTable('books') ? Book::count() : 0;

        $availableCopies = 0;
        if (Schema::hasTable('books')) {
            $cols = Schema::getColumnListing('books');
            $availCol = collect(['available_copies', 'available_qty', 'available', 'available_stock'])
                ->first(fn ($c) => in_array($c, $cols, true));
            if ($availCol) {
                $availableCopies = (int) Book::sum($availCol);
            }
        }

        $totalCategories = Schema::hasTable('categories') ? Category::count() : 0;
        $totalServices = Schema::hasTable('library_services') ? DB::table('library_services')->count() : 0;
        $totalFaqs = Schema::hasTable('library_faqs') ? DB::table('library_faqs')->count() : 0;
        $totalUsers = Schema::hasTable('users') ? DB::table('users')->count() : 0;

        return response()->json([
            'success' => true,
            'message' => 'Staff dashboard statistics loaded.',
            'data' => [
                'total_books' => $totalBooks,
                'available_copies' => $availableCopies,
                'total_categories' => $totalCategories,
                'total_services' => $totalServices,
                'total_faqs' => $totalFaqs,
                'total_users' => $totalUsers,
            ],
        ]);
    }

    /**
     * GET /api/staff/services-manage
     * ទាញទិន្នន័យសេវាកម្ម ម៉ោងធ្វើការ និង FAQ ទាំងអស់សម្រាប់ Staff CRUD
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Service management data retrieved.',
            'data' => $this->serviceManager->getServicePageData(false),
        ]);
    }

    /**
     * POST /api/staff/services
     */
    public function storeService(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title_en' => ['required', 'string', 'max:150'],
            'title_km' => ['required', 'string', 'max:150'],
            'description_en' => ['required', 'string', 'max:2000'],
            'description_km' => ['required', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:20'],
            'link_to' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $item = $this->serviceManager->createService($validated, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'Service created successfully.',
                'data' => $item,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * PUT /api/staff/services/{id}
     */
    public function updateService(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'title_en' => ['required', 'string', 'max:150'],
            'title_km' => ['required', 'string', 'max:150'],
            'description_en' => ['required', 'string', 'max:2000'],
            'description_km' => ['required', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:20'],
            'link_to' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $item = $this->serviceManager->updateService($id, $validated, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'Service updated successfully.',
                'data' => $item,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/staff/services/{id}
     */
    public function destroyService(Request $request, int $id): JsonResponse
    {
        try {
            $this->serviceManager->deleteService($id, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'Service deleted successfully.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * PUT /api/staff/service-settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weekday_hours' => ['required', 'string', 'max:100'],
            'saturday_hours' => ['required', 'string', 'max:100'],
            'sunday_hours' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['required', 'email', 'max:150'],
            'loan_days' => ['required', 'integer', 'min:1', 'max:90'],
            'renew_max' => ['required', 'integer', 'min:0', 'max:10'],
            'renew_days' => ['required', 'integer', 'min:1', 'max:60'],
            'fine_per_day' => ['required', 'numeric', 'min:0'],
            'max_unpaid_fine' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $settings = $this->serviceManager->updateSettings($validated, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'Opening hours and library policies updated.',
                'data' => $settings,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/staff/faqs
     */
    public function storeFaq(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_en' => ['required', 'string', 'max:255'],
            'question_km' => ['required', 'string', 'max:255'],
            'answer_en' => ['required', 'string', 'max:3000'],
            'answer_km' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $faq = $this->serviceManager->createFaq($validated, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'FAQ created successfully.',
                'data' => $faq,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * PUT /api/staff/faqs/{id}
     */
    public function updateFaq(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'question_en' => ['required', 'string', 'max:255'],
            'question_km' => ['required', 'string', 'max:255'],
            'answer_en' => ['required', 'string', 'max:3000'],
            'answer_km' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $faq = $this->serviceManager->updateFaq($id, $validated, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'FAQ updated successfully.',
                'data' => $faq,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/staff/faqs/{id}
     */
    public function destroyFaq(Request $request, int $id): JsonResponse
    {
        try {
            $this->serviceManager->deleteFaq($id, $request->user()->id);
            return response()->json([
                'success' => true,
                'message' => 'FAQ deleted successfully.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}