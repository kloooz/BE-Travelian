<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\Seller\RouteController;
use App\Http\Controllers\Api\Seller\ScheduleController;
use App\Http\Controllers\Api\Seller\ServiceController;
use App\Http\Controllers\Api\User\BookingController;
use App\Http\Controllers\Api\User\PaymentController;
use App\Http\Controllers\Api\User\RefundController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/admin/register', [AuthController::class, 'registerAdmin']); // Special Admin Register
Route::post('/seller/register', [AuthController::class, 'registerSeller']); // Seller Registration
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (Sanctum Auth)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ==========================================
    // USER Routes
    // ==========================================
    Route::middleware('role:USER')->group(function () {
        // Booking Management
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        
        // Payment
        Route::get('/payments/{bookingId}', [PaymentController::class, 'status']);
        Route::post('/payments/{bookingId}', [PaymentController::class, 'process']);

        // Refund
        Route::post('/bookings/{id}/refund', [RefundController::class, 'requestRefund']);
    });

    // ==========================================
    // SELLER Routes
    // ==========================================
    Route::middleware('role:SELLER')->prefix('seller')->group(function () {
        // Service Management
        Route::apiResource('services', ServiceController::class);
        
        // Route Management
        Route::get('/services/{serviceId}/routes', [RouteController::class, 'index']);
        Route::post('/services/{serviceId}/routes', [RouteController::class, 'store']);
        Route::put('/routes/{id}', [RouteController::class, 'update']);
        Route::delete('/routes/{id}', [RouteController::class, 'destroy']);

        // Schedule Management
        Route::get('/routes/{routeId}/schedules', [ScheduleController::class, 'index']);
        Route::post('/routes/{routeId}/schedules', [ScheduleController::class, 'store']);
        Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
        Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy']);
    });

    // ==========================================
    // ADMIN Routes
    // ==========================================
    Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'stats']);
        Route::get('/bookings', [AdminDashboardController::class, 'bookings']);
        Route::get('/transactions', [AdminDashboardController::class, 'transactions']);
        Route::get('/users', [AdminDashboardController::class, 'users']);
        Route::get('/sellers', [AdminDashboardController::class, 'sellers']);
    });

    // ==========================================
    // SHARED Routes (Authorized)
    // ==========================================
    // Check-in (Could be accessible by ADMIN too, or a specific CHECKIN_AGENT role)
    // For now, let's allow it for testing, or maybe a Seller app
    Route::post('/checkin', [CheckInController::class, 'validateTicket']);
});
