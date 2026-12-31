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
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LoanReportController;
use App\Http\Controllers\LibrarianDashboardController;
use App\Http\Controllers\LibrarianController;
use App\Http\Controllers\StudentPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Public Routes (មិនបាច់ Login / គ្មាន Token ក៏ហៅបាន - ប្រើបានគ្រប់ Roles)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:5,1', \App\Http\Middleware\RecordLogin::class]);

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/home/index', [PublicHomeController::class, 'index']);
    Route::get('/public/home-data', [PublicHomeController::class, 'index']);
    Route::get('/home/books/{id}', [PublicHomeController::class, 'show'])->whereNumber('id');
    Route::get('/public/library-info', [PublicHomeController::class, 'libraryInfo']);

    Route::get('/books', [PublicHomeController::class, 'books']);
    Route::get('/books/{id}', [PublicHomeController::class, 'show'])->whereNumber('id');
    Route::get('/public/books', [PublicHomeController::class, 'books']);
    Route::get('/physical-books', [PublicHomeController::class, 'books']);
    Route::get('/digital-books', [PublicHomeController::class, 'digitalBooks']);
    Route::get('/digital-books/{id}/view', [PublicHomeController::class, 'viewDigitalBook'])->whereNumber('id');
    Route::get('/categories', [PublicHomeController::class, 'categories']);
    Route::get('/public/categories', [PublicHomeController::class, 'categories']);
});

/*
|--------------------------------------------------------------------------
| 2. Protected Routes (ត្រូវការ Header: Authorization: Bearer <token>)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', \App\Http\Middleware\LogActivity::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/notifications', [\App\Http\Controllers\PortalController::class, 'notifications']);

    // Role 1: ADMIN តែប៉ុណ្ណោះ
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        // គ្រប់គ្រងអ្នកប្រើប្រាស់ (role_id: 1 admin, 2 librarian, 3 student)
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);

        // តួនាទី និងការអនុញ្ញាត (Role & Permission Matrix)
        Route::get('/permissions', [AdminPermissionController::class, 'index']);
        Route::put('/permissions', [AdminPermissionController::class, 'update']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/settings', [\App\Http\Controllers\PortalController::class, 'settings']);
        Route::put('/settings', [\App\Http\Controllers\PortalController::class, 'saveSettings']);
        Route::get('/login-history', [\App\Http\Controllers\PortalController::class, 'loginHistory']);
        Route::put('/announcements/{id}', [\App\Http\Controllers\PortalController::class, 'updateAnnouncement'])->whereNumber('id');
        Route::get('/backups', [\App\Http\Controllers\PortalController::class, 'backups']);
        Route::post('/backups', [\App\Http\Controllers\PortalController::class, 'createBackup']);
        Route::get('/backups/{name}', [\App\Http\Controllers\PortalController::class, 'downloadBackup']);
        Route::post('/backups/{name}/restore', [\App\Http\Controllers\PortalController::class, 'restoreBackup']);
        Route::get('/announcements', [\App\Http\Controllers\PortalController::class, 'announcements']);
        Route::post('/announcements', [\App\Http\Controllers\PortalController::class, 'addAnnouncement']);
        Route::delete('/announcements/{id}', [\App\Http\Controllers\PortalController::class, 'deleteAnnouncement'])->whereNumber('id');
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
        Route::post('/circulation/renew', [CirculationController::class, 'renew']);
        Route::get('/circulation/options', [CirculationController::class, 'options']);
        Route::get('/circulation/loans', [CirculationController::class, 'loans']);
        Route::get('/borrow-requests', [\App\Http\Controllers\BorrowRequestController::class, 'pending']);
        Route::get('/reservations', [\App\Http\Controllers\BorrowRequestController::class, 'reservations']);
        Route::get('/return-requests', [\App\Http\Controllers\BorrowRequestController::class, 'returnRequests']);
        Route::get('/borrow-standing', [\App\Http\Controllers\BorrowRequestController::class, 'standing']);
        Route::post('/students/{id}/block', [\App\Http\Controllers\BorrowRequestController::class, 'block'])->whereNumber('id');
        Route::post('/students/{id}/unblock', [\App\Http\Controllers\BorrowRequestController::class, 'unblock'])->whereNumber('id');
        Route::post('/reservations/{id}/approve', [\App\Http\Controllers\BorrowRequestController::class, 'approveReservation'])->whereNumber('id');
        Route::post('/reservations/{id}/reject', [\App\Http\Controllers\BorrowRequestController::class, 'rejectReservation'])->whereNumber('id');
        Route::post('/borrow-requests/{id}/approve', [\App\Http\Controllers\BorrowRequestController::class, 'approve'])->whereNumber('id');
        Route::post('/borrow-requests/{id}/reject', [\App\Http\Controllers\BorrowRequestController::class, 'reject'])->whereNumber('id');

        // គ្រប់គ្រងប្រភេទ (ប្រើក្នុងរបាយការណ៍ R2)
        Route::get('/categories-manage', [CategoryController::class, 'index']);
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id');

        Route::get('/librarian-dashboard', [LibrarianDashboardController::class, 'index']);

        // និស្សិត, ពិន័យ, អ្នកនិពន្ធ, សៀវភៅឌីជីថល
        Route::get('/students', [LibrarianController::class, 'students']);
        Route::get('/students/{id}/loans', [LibrarianController::class, 'studentLoans'])->whereNumber('id');
        Route::get('/fines', [LibrarianController::class, 'fines']);
        Route::post('/fines/{id}/{action}', [LibrarianController::class, 'settleFine'])->whereNumber('id')->whereIn('action', ['pay', 'waive']);
        Route::get('/authors', [LibrarianController::class, 'authors']);
        Route::post('/authors', [LibrarianController::class, 'saveAuthor']);
        Route::put('/authors/{id}', [LibrarianController::class, 'saveAuthor'])->whereNumber('id');
        Route::delete('/authors/{id}', [LibrarianController::class, 'deleteAuthor'])->whereNumber('id');
        Route::get('/digital-books', [LibrarianController::class, 'digitalBooks']);
        Route::post('/digital-books', [LibrarianController::class, 'storeDigitalBook']);
        Route::get('/digital-books/{id}/download', [LibrarianController::class, 'downloadDigitalBook'])->whereNumber('id');
        Route::delete('/digital-books/{id}', [LibrarianController::class, 'deleteDigitalBook'])->whereNumber('id');

        // របាយការណ៍ខ្ចី និងសង
        Route::get('/loans-report', [LoanReportController::class, 'index']);

        // របាយការណ៍ R1-R3 (មើល JSON + Export CSV / PDF)
        Route::get('/reports/categories', [ReportController::class, 'categories']);
        Route::get('/reports/{code}', [ReportController::class, 'show'])->where('code', 'r1|r2|r3');
        Route::get('/reports/{code}/csv', [ReportController::class, 'csv'])->where('code', 'r1|r2|r3');
        Route::get('/reports/{code}/pdf', [ReportController::class, 'pdf'])->where('code', 'r1|r2|r3');
    });

    // Role 3: STUDENT តែប៉ុណ្ណោះ
    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/borrow-requests', [\App\Http\Controllers\BorrowRequestController::class, 'mine']);
        Route::get('/return-requests', [\App\Http\Controllers\BorrowRequestController::class, 'myReturnRequests']);
        Route::post('/loans/{id}/return-request', [\App\Http\Controllers\BorrowRequestController::class, 'requestReturn'])->whereNumber('id');
        Route::post('/borrow-requests', [\App\Http\Controllers\BorrowRequestController::class, 'store']);
        Route::delete('/borrow-requests/{id}', [\App\Http\Controllers\BorrowRequestController::class, 'cancel'])->whereNumber('id');
        Route::get('/my-loans', [StudentPortalController::class, 'myLoans']);
        Route::post('/reservations', [StudentPortalController::class, 'reserveBook']);
        Route::get('/reservations', [\App\Http\Controllers\PortalController::class, 'reservations']);
        Route::delete('/reservations/{id}', [\App\Http\Controllers\PortalController::class, 'cancel'])->whereNumber('id');
        Route::get('/fines', [\App\Http\Controllers\PortalController::class, 'fines']);
        Route::put('/password', [\App\Http\Controllers\PortalController::class, 'password']);
    });
});