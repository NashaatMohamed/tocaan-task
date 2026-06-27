<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider (or bootstrap/app.php in
| Laravel 11+) and all of them will be assigned to the "api" middleware group.
|
*/

// Auth Routes (Public)
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected Routes (Required Authentication)
Route::middleware('auth:api')->group(function () {
    // Auth Actions
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Order CRUD & Transitions
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::put('/orders/{id}', [OrderController::class, 'update']);
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']);
    Route::post('/orders/{id}/confirm', [OrderController::class, 'confirm']);

    // Payments Management
    Route::get('/orders/{orderId}/payments', [PaymentController::class, 'index']);
    Route::post('/orders/{orderId}/payments', [PaymentController::class, 'store']);
    Route::get('/orders/{orderId}/payments/{id}', [PaymentController::class, 'show']);
});
