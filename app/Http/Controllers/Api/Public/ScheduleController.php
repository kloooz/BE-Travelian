<?php

namespace App\Http\Controllers\Api\Public;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Search schedules
     */
    public function search(Request $request)
    {
        $request->validate([
            'origin_city' => 'required|string|size:4',
            'destination_city' => 'required|string|size:4',
            'date' => 'required|date',
        ]);

        try {
            $schedules = Schedule::with(['route.service'])
                ->whereHas('route', function ($query) use ($request) {
                    $query->where('origin_city_code', $request->origin_city)
                          ->where('destination_city_code', $request->destination_city);
                })
                ->where('is_active', true)
               
                ->whereDate('departure_time', $request->date)
                ->withSum(['bookings as booked_seats_count' => function ($query) {
                    $query->whereIn('status', ['PENDING', 'PAID', 'CONFIRMED']);
                }], 'num_seats')
                ->orderBy('departure_time')
                ->get();

            // Transform to include calculated fields if necessary
            $transformedSchedules = $schedules->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'route' => $schedule->route,
                    'departure_time' => $schedule->departure_time->format('H:i:s'),
                    'arrival_time' => $schedule->arrival_time ? $schedule->arrival_time->format('H:i:s') : null,
                    'arrival_time' => $schedule->arrival_time ? $schedule->arrival_time->format('H:i:s') : null,
                    'available_seat' => max(0, $schedule->route->service->default_seat - ($schedule->booked_seats_count ?? 0)),
                    'price_total' => $schedule->route->fixed_price, 
                    'vehicle_name' => $schedule->route->service->vehicle_type === 'SHUTTLE_CAR' ? 'Toyota Hiace Premiere' : $schedule->route->service->vehicle_type,
                    'vehicle_type' => $schedule->route->service->vehicle_type,
                    'date' => $schedule->departure_time->format('Y-m-d'),
                ];
            });

            return ResponseHelper::success($transformedSchedules);

        } catch (\Exception $e) {
            return ResponseHelper::error('Search failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get schedule details
     */
    public function show($id)
    {
        try {
            $schedule = Schedule::with(['route.service'])->findOrFail($id);

            // Get Booked Seats
            $bookedSeats = \App\Models\Booking::where('schedule_id', $schedule->id)
                ->whereIn('status', ['PENDING', 'PAID', 'CONFIRMED'])
                ->whereNotNull('seats')
                ->get()
                ->pluck('seats')
                ->flatten()
                ->map(fn($val) => (int)$val)
                ->unique()
                ->values()
                ->toArray();

            $data = [
                'id' => $schedule->id,
                'route' => $schedule->route,
                'departure_time' => $schedule->departure_time->format('H:i:s'),
                'arrival_time' => $schedule->arrival_time ? $schedule->arrival_time->format('H:i:s') : null,
                'available_seat' => max(0, $schedule->route->service->default_seat - count($bookedSeats)),
                'seats_booked' => $bookedSeats,
                'price_total' => $schedule->route->fixed_price,
                'vehicle_name' => $schedule->route->service->vehicle_type === 'SHUTTLE_CAR' ? 'Toyota Hiace Premiere' : $schedule->route->service->vehicle_type,
                'vehicle_type' => $schedule->route->service->vehicle_type,
                'date' => $schedule->departure_time->format('Y-m-d'),
            ];

            return ResponseHelper::success($data);

        } catch (\Exception $e) {
            return ResponseHelper::error('Schedule not found', 404);
        }
    }
}
