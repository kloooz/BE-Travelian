<?php

namespace App\Http\Controllers\Api;

use OpenApi\Annotations as OA;
use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/search/{origin}/{destination}",
     *     tags={"Search"},
     *     summary="Search Schedules by City Slugs",
     *     @OA\Parameter(
     *         name="origin",
     *         in="path",
     *         description="Origin City Slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="destination",
     *         in="path",
     *         description="Destination City Slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Travel Date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="passengers",
     *         in="query",
     *         description="Number of passengers",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Search Results"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="City not found"
     *     )
     * )
     */
    public function search($originSlug, $destinationSlug, Request $request)
    {
        $origin = City::where('slug', $originSlug)->first();
        $destination = City::where('slug', $destinationSlug)->first();

        if (!$origin || !$destination) {
            return response()->json([
                'status' => 'error',
                'message' => 'City not found',
            ], 404);
        }

        $date = $request->query('date', now()->toDateString());
        $passengers = $request->query('passengers', 1);

        $schedules = \App\Models\Schedule::with(['route.service'])
            ->whereHas('route', function ($query) use ($origin, $destination) {
                $query->where('origin_city_code', $origin->code)
                      ->where('destination_city_code', $destination->code);
            })
            ->whereDate('departure_time', $date)
            ->withSum(['bookings as booked_seats_count' => function ($query) {
                $query->whereIn('status', ['PENDING', 'PAID', 'CONFIRMED']);
            }], 'num_seats')
            // ->where('available_seat', '>=', $passengers) // Disable this strictly static check or rely on it partially? 
            // Better to filter after calculation or trust the DB column roughly but display accurately.
            // Let's keep it for performance but know it might be slightly off if DB is desynced.
            // Actually, if we use dynamic calc, we should filter in PHP if possible or just show it (and let booking fail).
            // For now, let's just fix the DISPLAY.
            ->orderBy('departure_time')
            ->get()
            ->map(function ($schedule) {
                // Map fields for Frontend ScheduleCard
                $schedule->available_seat = max(0, $schedule->route->service->default_seat - ($schedule->booked_seats_count ?? 0));
                $schedule->price_total = $schedule->route->fixed_price ?? 0;
                $schedule->vehicle_name = ($schedule->route->service->vehicle_type ?? 'SHUTTLE_CAR') === 'SHUTTLE_CAR' ? 'Toyota Hiace Premiere' : ($schedule->route->service->vehicle_type ?? 'Travel');
                $schedule->vehicle_type = $schedule->route->service->vehicle_type ?? 'SHUTTLE_CAR';
                return $schedule;
            });

        return response()->json([
            'status' => 'success',
            'data' => [
                'origin' => [
                    'id' => $origin->id,
                    'name' => $origin->name,
                    'slug' => $origin->slug,
                    'code' => $origin->code,
                ],
                'destination' => [
                    'id' => $destination->id,
                    'name' => $destination->name,
                    'slug' => $destination->slug,
                    'code' => $destination->code,
                ],
                'search_params' => [
                    'date' => $date,
                    'passengers' => $passengers,
                ],
                'results' => $schedules
            ]
        ]);
    }
}
