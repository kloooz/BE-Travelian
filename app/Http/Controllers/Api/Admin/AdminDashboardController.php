<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
                'total_bookings' => Booking::count(),
                'active_bookings' => Booking::where('status', 'PAID')->count(),
                'total_revenue' => Booking::where('status', 'PAID')->sum('total_price'),
                'recent_bookings' => Booking::with('user')->latest()->take(5)->get(),
                'chart_data' => $this->getDailyStats($request),
                'monthly_stats' => $this->getMonthlyStats($request->input('year', date('Y'))),
            ];

            return ResponseHelper::success($stats);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch stats: ' . $e->getMessage(), 500);
        }
    }

    private function getDailyStats(Request $request)
    {
        $endDate = $request->input('end_date') ? \Carbon\Carbon::parse($request->input('end_date')) : now();
        $startDate = $request->input('start_date') ? \Carbon\Carbon::parse($request->input('start_date')) : now()->subDays(29);

        // Fetch grouped data
        $revenues = Booking::where('status', 'PAID')
            ->whereBetween('created_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as total')
            ->groupBy('date')
            ->pluck('total', 'date');
            
        $bookings = Booking::whereBetween('created_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        // Fill missing dates
        $chartData = [];
        $current = clone $startDate;
        while ($current <= $endDate) {
            $date = $current->format('Y-m-d');
            $chartData[] = [
                'date' => $current->format('d M'),
                'full_date' => $date,
                'revenue' => $revenues[$date] ?? 0,
                'bookings' => $bookings[$date] ?? 0,
            ];
            $current->addDay();
        }

        return $chartData;
    }

    private function getMonthlyStats($year)
    {
        // Fetch grouped data by month for the selected year
        $revenues = Booking::where('status', 'PAID')
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as month, SUM(total_price) as total')
            ->groupBy('month')
            ->pluck('total', 'month');
            
        $bookings = Booking::whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->groupBy('month')
            ->pluck('count', 'month');

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
            7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
        ];

        $chartData = [];
        foreach ($months as $num => $name) {
            $chartData[] = [
                'date' => $name,
                'full_date' => "$name $year",
                'revenue' => $revenues[$num] ?? 0,
                'bookings' => $bookings[$num] ?? 0,
            ];
        }

        return $chartData;
    }

    /**
     * List all bookings
     */
    public function bookings(Request $request)
    {
        try {
            $bookings = Booking::with(['user', 'schedule.route.service', 'transaction'])
                ->when($request->filled('status'), function ($query) use ($request) {
                    return $query->where('status', $request->status);
                })
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->search;
                    return $query->where(function($q) use ($search) {
                        $q->where('booking_code', 'like', "%{$search}%")
                          ->orWhere('traveler_name', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(15);

            return ResponseHelper::success($bookings);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch bookings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update booking status
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:PENDING,PAID,CANCELLED',
        ]);

        try {
            $booking = Booking::findOrFail($id);
            $booking->update(['status' => $request->status]);

            return ResponseHelper::success($booking, 'Booking status updated successfully');
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to update status: ' . $e->getMessage(), 400);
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
     * Generate demo data
     */
    public function seed()
    {
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            Booking::truncate();
            Transaction::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            $users = User::where('role', 'USER')->get();
            $schedules = \App\Models\Schedule::with('route')->get();
            
            if ($users->isEmpty() || $schedules->isEmpty()) {
                return ResponseHelper::error('Please seed users and schedules first', 400);
            }

            $batchSize = 50;
            $faker = \Faker\Factory::create('id_ID');

            // Generate bookings for the last 60 days
            for ($i = 0; $i < $batchSize; $i++) {
                $user = $users->random();
                $schedule = $schedules->random();
                $createdAt = $faker->dateTimeBetween('-60 days', 'now');
                
                // Create Booking
                $booking = Booking::create([
                    'user_id' => $user->id,
                    'schedule_id' => $schedule->id,
                    'booking_code' => 'BKG-' . strtoupper(Str::random(10)),
                    'traveler_name' => $user->name,
                    'traveler_phone' => $user->phone ?? '08123456789',
                    'traveler_nik' => $faker->numerify('################'),
                    'num_seats' => 1,
                    'seats' => ['A' . $faker->numberBetween(1, 10)],
                    'passengers' => [
                        [
                            'name' => $user->name,
                            'nik' => $faker->numerify('################')
                        ]
                    ], 
                    'total_price' => $schedule->route->fixed_price,
                    'status' => 'PAID',
                    'expired_at' => null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                // Create Transaction (Revenue)
                Transaction::create([
                    'booking_id' => $booking->id,
                    'user_id' => $user->id,
                    'amount' => $booking->total_price,
                    'payment_method' => 'TRANSFER',
                    'status' => 'SUCCESS',
                    'paid_at' => $createdAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            return ResponseHelper::success(null, 'Demo data generated successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to generate data: ' . $e->getMessage(), 500);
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
}
