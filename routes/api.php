<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FinancialRecordController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// ── Public routes (no auth needed) ───────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);


// ── Protected routes (require valid Sanctum token) ────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // Financial records — all authenticated users can read
    Route::get('/financial-records', [FinancialRecordController::class, 'index']);

    // Dashboard summary
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);


    // ── Admin-only routes ─────────────────────────────────────
    Route::middleware('admin')->group(function () {

        // Financial records — CRUD (admin only)
        Route::post(  '/financial-records',      [FinancialRecordController::class, 'store']);
        Route::put(   '/financial-records/{id}', [FinancialRecordController::class, 'update']);
        Route::delete('/financial-records/{id}', [FinancialRecordController::class, 'destroy']);

        // User management — full CRUD + toggle
        Route::get(   '/admin/users',              [UserController::class, 'index']);
        Route::post(  '/admin/users',              [UserController::class, 'store']);
        Route::put(   '/admin/users/{id}',         [UserController::class, 'update']);
        Route::delete('/admin/users/{id}',         [UserController::class, 'destroy']);
        Route::patch( '/admin/users/{id}/toggle',  [UserController::class, 'toggle']);
    });
});
