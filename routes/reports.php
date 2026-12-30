<?php

use App\Http\Controllers\Admin\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('admin/reports')->group(function () {
    Route::get('categories', [ReportController::class, 'categories']);
    Route::get('{code}', [ReportController::class, 'show'])->whereIn('code', ['r1', 'r2', 'r3']);
    Route::get('{code}/csv', [ReportController::class, 'csv'])->whereIn('code', ['r1', 'r2', 'r3']);
    Route::get('{code}/pdf', [ReportController::class, 'pdf'])->whereIn('code', ['r1', 'r2', 'r3']);
});
