<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\RouteController;
use App\Http\Controllers\Api\Admin\ScheduleController;
use App\Http\Controllers\Api\Admin\ServiceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckInController;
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
Route::post('/admin/register', [AuthController::class, 'registerAdmin']); 

// Public Location Routes
use App\Http\Controllers\Api\LocationController;

Route::prefix('locations')->group(function () {
    Route::get('provinces', [LocationController::class, 'provinces']);
    Route::get('cities', [LocationController::class, 'cities']);
    Route::get('districts', [LocationController::class, 'districts']);
    Route::get('villages', [LocationController::class, 'villages']);
});

Route::post('/login', [AuthController::class, 'login']);

// Public Schedule Routes
use App\Http\Controllers\Api\Public\ScheduleController as PublicScheduleController;
Route::get('/schedules', [PublicScheduleController::class, 'search']);
Route::get('/schedules/{id}', [PublicScheduleController::class, 'show']);

use App\Http\Controllers\Api\SearchController;
Route::get('/search/{origin}/{destination}', [SearchController::class, 'search']);
Route::post('/bookings', [BookingController::class, 'store']);

// Payment (Public access for Admin/Guests)
Route::get('/payments/{bookingId}', [PaymentController::class, 'status']);
Route::post('/payments/{bookingId}', [PaymentController::class, 'process']);


// Protected Routes (Sanctum Auth)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ==========================================
    // USER Routes
    // ==========================================
    Route::middleware('role:USER,ADMIN,BOSS')->group(function () {
        // Booking Management
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        
        // Refund
        Route::post('/bookings/{id}/refund', [RefundController::class, 'requestRefund']);
    });

    // Shared Booking Details (User & Admin)
    Route::get('/bookings/{id}', [BookingController::class, 'show']);

    // ==========================================
    // ADMIN / BOSS Routes
    // ==========================================
    // Both Admin and Boss can manage services
    Route::middleware('role:ADMIN,BOSS')->prefix('admin')->group(function () {
        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);
        Route::post('/dashboard/seed', [AdminDashboardController::class, 'seed']);
        Route::get('/bookings', [AdminDashboardController::class, 'bookings']);
        Route::put('/bookings/{id}/status', [AdminDashboardController::class, 'updateStatus']);
        Route::get('/transactions', [AdminDashboardController::class, 'transactions']);
        Route::get('/users', [AdminDashboardController::class, 'users']);
        // Route::get('/sellers', [AdminDashboardController::class, 'sellers']); // Removed seller management

        // Service Management
        Route::apiResource('services', ServiceController::class);
        
        // Route Management
        Route::get('/routes', [RouteController::class, 'getAllRoutes']);
        Route::get('/services/{serviceId}/routes', [RouteController::class, 'index']);
        Route::post('/services/{serviceId}/routes', [RouteController::class, 'store']);
        Route::put('/routes/{id}', [RouteController::class, 'update']);
        Route::delete('/routes/{id}', [RouteController::class, 'destroy']);

        // Schedule Management
        Route::get('/schedules', [ScheduleController::class, 'getAllSchedules']);
        Route::get('/routes/{routeId}/schedules', [ScheduleController::class, 'index']);
        Route::post('/routes/{routeId}/schedules', [ScheduleController::class, 'store']);
        Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
        Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy']);
    });

    // ==========================================
    // SHARED Routes (Authorized)
    // ==========================================
    Route::post('/checkin', [CheckInController::class, 'validateTicket']);
});
