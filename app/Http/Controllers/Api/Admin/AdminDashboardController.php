<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Seller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard Overview (Stats)
     */
    public function stats(Request $request)
    {
        try {
            $stats = [
                'total_users' => User::where('role', 'USER')->count(),
                'total_sellers' => User::where('role', 'SELLER')->count(),
                'total_bookings' => Booking::count(),
                'active_bookings' => Booking::where('status', 'PAID')->count(),
                'total_revenue' => Transaction::where('status', 'SUCCESS')->sum('amount'),
                'recent_bookings' => Booking::with('user')->latest()->take(5)->get(),
            ];

            return ResponseHelper::success($stats);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch stats: ' . $e->getMessage(), 500);
        }
    }

    /**
     * List all bookings
     */
    public function bookings(Request $request)
    {
        try {
            $bookings = Booking::with(['user', 'schedule.route.service', 'transaction'])
                ->when($request->status, function ($query, $status) {
                    return $query->where('status', $status);
                })
                ->when($request->booking_code, function ($query, $code) {
                    return $query->where('booking_code', 'like', "%{$code}%");
                })
                ->latest()
                ->paginate(15);

            return ResponseHelper::success($bookings);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch bookings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * List all transactions
     */
    public function transactions(Request $request)
    {
        try {
            $transactions = Transaction::with(['booking.user'])
                ->when($request->status, function ($query, $status) {
                    return $query->where('status', $status);
                })
                ->latest()
                ->paginate(15);

            return ResponseHelper::success($transactions);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch transactions: ' . $e->getMessage(), 500);
        }
    }

    /**
     * List all users
     */
    public function users(Request $request)
    {
        try {
            $users = User::with('userProfile')
                ->where('role', 'USER')
                ->latest()
                ->paginate(15);

            return ResponseHelper::success($users);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch users: ' . $e->getMessage(), 500);
        }
    }

    /**
     * List all sellers
     */
    public function sellers(Request $request)
    {
        try {
            $sellers = Seller::with('user')
                ->latest()
                ->paginate(15);

            return ResponseHelper::success($sellers);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch sellers: ' . $e->getMessage(), 500);
        }
    }
}
