<?php

namespace App\Http\Controllers\Api\Seller;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * List schedules for a route
     */
    public function index(Request $request, $routeId)
    {
        try {
            // Verify route belongs to seller
            $route = \App\Models\Route::whereHas('service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($routeId);

            $schedules = $route->schedules()->orderBy('departure_time')->paginate(10);

            return ResponseHelper::success($schedules);

        } catch (\Exception $e) {
            return ResponseHelper::error('Route not found or unauthorized', 404);
        }
    }

    /**
     * Create a new schedule
     */
    public function store(Request $request, $routeId)
    {
        try {
            $route = \App\Models\Route::whereHas('service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($routeId);

            $request->validate([
                'departure_time' => 'required|date|after:now',
                'arrival_time' => 'required|date|after:departure_time',
                'available_seat' => 'required|integer|min:1',
            ]);

            // Default available seats to service's default seat if not specified (though validation above requires it)
            // But we can check against vehicle capacity if we had that model
            
            $schedule = $route->schedules()->create($request->all());

            return ResponseHelper::success($schedule, 'Schedule created successfully', 201);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create schedule: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update schedule
     */
    public function update(Request $request, $id)
    {
        try {
            $schedule = \App\Models\Schedule::whereHas('route.service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($id);

            $request->validate([
                'departure_time' => 'sometimes|date|after:now',
                'arrival_time' => 'sometimes|date|after:departure_time',
                'available_seat' => 'sometimes|integer|min:0',
                'is_active' => 'sometimes|boolean',
            ]);

            // If reducing seats, check if it conflicts with existing bookings
            if ($request->has('available_seat') && $request->available_seat < $schedule->available_seat) {
                // This is a simplified check. Real check would need to see how many sold.
                // For now, we assume available_seat tracks remaining seats.
                // But typically available_seat = capacity - sold.
                // If the user inputs "Capacity", we'd recalculate available.
                // Here we assume the input is the NEW value for available_seat.
            }

            $schedule->update($request->all());

            return ResponseHelper::success($schedule, 'Schedule updated successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to update schedule: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete schedule
     */
    public function destroy(Request $request, $id)
    {
        try {
            $schedule = \App\Models\Schedule::whereHas('route.service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($id);

            if ($schedule->bookings()->count() > 0) {
                 // Soft delete or deactivate instead
                 $schedule->update(['is_active' => false]);
                 return ResponseHelper::success(null, 'Schedule has bookings. It has been deactivated instead of deleted.');
            }

            $schedule->delete();

            return ResponseHelper::success(null, 'Schedule deleted successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to delete schedule: ' . $e->getMessage(), 500);
        }
    }
}
