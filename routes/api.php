<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminPermissionController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\LibrarySettingController;
use App\Http\Controllers\BookManagementController;
use App\Http\Controllers\ServiceManagementController;
use App\Http\Controllers\CirculationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Public Routes (មិនបាច់ Login / គ្មាន Token ក៏ហៅបាន - ប្រើបានគ្រប់ Roles)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/home/index', [PublicHomeController::class, 'index']);
    Route::get('/public/home-data', [PublicHomeController::class, 'index']);
    Route::get('/home/books/{id}', [PublicHomeController::class, 'show'])->whereNumber('id');
    Route::get('/public/library-info', [PublicHomeController::class, 'libraryInfo']);

    Route::get('/books', [PublicHomeController::class, 'books']);
    Route::get('/books/{id}', [PublicHomeController::class, 'show'])->whereNumber('id');
    Route::get('/public/books', [PublicHomeController::class, 'books']);
    Route::get('/physical-books', [PublicHomeController::class, 'books']);
    Route::get('/digital-books', [PublicHomeController::class, 'books']);
    Route::get('/categories', [PublicHomeController::class, 'categories']);
    Route::get('/public/categories', [PublicHomeController::class, 'categories']);
});

/*
|--------------------------------------------------------------------------
| 2. Protected Routes (ត្រូវការ Header: Authorization: Bearer <token>)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Role 1: ADMIN តែប៉ុណ្ណោះ
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        // គ្រប់គ្រងអ្នកប្រើប្រាស់ (role_id: 1 admin, 2 librarian, 3 student)
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);

        // ម៉ាទ្រីសសិទ្ធិ (Role & Permission Matrix)
        Route::get('/permissions', [AdminPermissionController::class, 'index']);
        Route::put('/permissions', [AdminPermissionController::class, 'update']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::put('/settings', [LibrarySettingController::class, 'update']);
    });

    // Role 2: ADMIN និង LIBRARIAN (ស្ថិតិ Dashboard, គ្រប់គ្រងសៀវភៅ, ប្រភេទ, សេវាកម្មបណ្ណាល័យ & ការខ្ចី-សង)
    Route::middleware('role:admin,librarian')->prefix('staff')->group(function () {
        Route::get('/dashboard', [ServiceManagementController::class, 'dashboardStats']);
        Route::apiResource('/books', BookManagementController::class);
        Route::post('/categories', [BookManagementController::class, 'storeCategory']);

        // គ្រប់គ្រងទំព័រ Service (Cards, Opening Hours & Rules, FAQs)
        Route::get('/services-manage', [ServiceManagementController::class, 'index']);
        Route::post('/services', [ServiceManagementController::class, 'storeService']);
        Route::put('/services/{id}', [ServiceManagementController::class, 'updateService'])->whereNumber('id');
        Route::delete('/services/{id}', [ServiceManagementController::class, 'destroyService'])->whereNumber('id');
        Route::put('/service-settings', [ServiceManagementController::class, 'updateSettings']);
        Route::post('/faqs', [ServiceManagementController::class, 'storeFaq']);
        Route::put('/faqs/{id}', [ServiceManagementController::class, 'updateFaq'])->whereNumber('id');
        Route::delete('/faqs/{id}', [ServiceManagementController::class, 'destroyFaq'])->whereNumber('id');

        Route::post('/circulation/issue', [CirculationController::class, 'issue']);
        Route::post('/circulation/return', [CirculationController::class, 'returnBook']);

        // របាយការណ៍ R1-R3 (មើល JSON + Export CSV / PDF)
        Route::get('/reports/categories', [ReportController::class, 'categories']);
        Route::get('/reports/{code}', [ReportController::class, 'show'])->where('code', 'r1|r2|r3');
        Route::get('/reports/{code}/csv', [ReportController::class, 'csv'])->where('code', 'r1|r2|r3');
        Route::get('/reports/{code}/pdf', [ReportController::class, 'pdf'])->where('code', 'r1|r2|r3');
    });

    // Role 3: STUDENT តែប៉ុណ្ណោះ
    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/my-loans', [StudentPortalController::class, 'myLoans']);
        Route::post('/reservations', [StudentPortalController::class, 'reserveBook']);
    });
});