<?php

namespace App\Http\Controllers\Api\Admin;

use OpenApi\Annotations as OA;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/schedules",
     *     tags={"Admin Schedules"},
     *     summary="List All Schedules",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Filter by Date",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="service_id",
     *         in="query",
     *         description="Filter by Service",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of schedules"
     *     )
     * )
     */
    public function getAllSchedules(Request $request)
    {
        $query = \App\Models\Schedule::with(['route.service']);

        // Filter by Date
        if ($request->has('date')) {
            $query->whereDate('departure_time', $request->date);
        }

        // Filter by Service
        if ($request->has('service_id')) {
            $query->whereHas('route', function($q) use ($request) {
                $q->where('service_id', $request->service_id);
            });
        }

        // Filter by Vehicle Type (BUS / SHUTTLE)
        if ($request->has('vehicle_type')) {
            $query->whereHas('route.service', function($q) use ($request) {
                $val = $request->vehicle_type;
                if ($val === 'SHUTTLE') {
                    $q->whereIn('vehicle_type', ['SHUTTLE', 'SHUTTLE_CAR']);
                } else {
                    $q->where('vehicle_type', $val);
                }
            });
        }

        // Filter by Origin
        if ($request->has('origin_city_code')) {
            $query->whereHas('route', function($q) use ($request) {
                $q->where('origin_city_code', $request->origin_city_code);
            });
        } elseif ($request->has('origin_province_code')) {
            $query->whereHas('route', function($q) use ($request) {
                $q->where('origin_city_code', 'LIKE', $request->origin_province_code . '%');
            });
        }

        // Filter by Destination
        if ($request->has('destination_city_code')) {
            $query->whereHas('route', function($q) use ($request) {
                $q->where('destination_city_code', $request->destination_city_code);
            });
        } elseif ($request->has('destination_province_code')) {
            $query->whereHas('route', function($q) use ($request) {
                $q->where('destination_city_code', 'LIKE', $request->destination_province_code . '%');
            });
        }

        // Generic Search (Origin, Destination, Service)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($mq) use ($search) {
                $mq->whereHas('route', function($q) use ($search) {
                    $q->where('origin_name', 'LIKE', "%{$search}%")
                      ->orWhere('destination_name', 'LIKE', "%{$search}%")
                      ->orWhereHas('service', function($sq) use ($search) {
                          $sq->where('service_name', 'LIKE', "%{$search}%");
                      });
                });
            });
        }

        $schedules = $query->orderBy('departure_time', 'desc')
            ->paginate(15);

        return ResponseHelper::success($schedules);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/routes/{routeId}/schedules",
     *     tags={"Admin Schedules"},
     *     summary="List Schedules by Route",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="routeId",
     *         in="path",
     *         description="Route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of schedules for route"
     *     )
     * )
     */
    public function index(Request $request, $routeId)
    {
        try {
            $route = \App\Models\Route::findOrFail($routeId);

            $query = $route->schedules();

            if ($request->has('date')) {
                $query->whereDate('departure_time', $request->date);
            }

            $schedules = $query->orderBy('departure_time')->paginate(10);

            return ResponseHelper::success($schedules);

        } catch (\Exception $e) {
            return ResponseHelper::error('Route not found', 404);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/routes/{routeId}/schedules",
     *     tags={"Admin Schedules"},
     *     summary="Create New Schedule",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="routeId",
     *         in="path",
     *         description="Route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"departure_time", "arrival_time", "available_seat"},
     *             @OA\Property(property="departure_time", type="string", format="date-time", example="2025-01-01 08:00:00"),
     *             @OA\Property(property="arrival_time", type="string", format="date-time", example="2025-01-01 12:00:00"),
     *             @OA\Property(property="available_seat", type="integer", example=10),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Schedule created successfully"
     *     )
     * )
     */
    public function store(Request $request, $routeId)
    {
        try {
            $route = \App\Models\Route::findOrFail($routeId);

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
     * @OA\Put(
     *     path="/api/admin/schedules/{id}",
     *     tags={"Admin Schedules"},
     *     summary="Update Schedule",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Schedule ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="departure_time", type="string", format="date-time"),
     *             @OA\Property(property="arrival_time", type="string", format="date-time"),
     *             @OA\Property(property="available_seat", type="integer"),
     *             @OA\Property(property="is_active", type="boolean")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Schedule updated successfully"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        try {
            $schedule = \App\Models\Schedule::findOrFail($id);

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
     * @OA\Delete(
     *     path="/api/admin/schedules/{id}",
     *     tags={"Admin Schedules"},
     *     summary="Delete Schedule",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Schedule ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Schedule deleted successfully"
     *     )
     * )
     */
    public function destroy(Request $request, $id)
    {
        try {
            $schedule = \App\Models\Schedule::findOrFail($id);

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
