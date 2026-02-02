<?php

namespace App\Http\Controllers\Api\Seller;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\PricingService;
use Illuminate\Http\Request;

class RouteController extends Controller
{
    private PricingService $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * List routes for a service
     */
    public function index(Request $request, $serviceId)
    {
        try {
            $service = $request->user()->seller->services()->findOrFail($serviceId);
            $routes = $service->routes()->with('schedules')->paginate(10);

            return ResponseHelper::success($routes);
        } catch (\Exception $e) {
            return ResponseHelper::error('Service not found or unauthorized', 404);
        }
    }

    /**
     * Create a new route
     */
    public function store(Request $request, $serviceId)
    {
        try {
            $service = $request->user()->seller->services()->findOrFail($serviceId);

            $rules = [
                'origin_name' => 'required|string|max:255',
                'destination_name' => 'required|string|max:255',
            ];

            // Additional validation for FIXED vs DYNAMIC routes
            if ($service->route_type === 'FIXED') {
                $rules = array_merge($rules, [
                    'fixed_price' => 'required|numeric|min:0',
                    'origin_lat' => 'nullable|numeric',
                    'origin_lng' => 'nullable|numeric',
                    'destination_lat' => 'nullable|numeric',
                    'destination_lng' => 'nullable|numeric',
                ]);
            } else {
                // For DYNAMIC routes (shuttle), origin/destination might be generic regions
                // But if they are specific points, we need coords
                $rules = array_merge($rules, [
                    'origin_lat' => 'nullable|numeric',
                    'origin_lng' => 'nullable|numeric',
                    'destination_lat' => 'nullable|numeric',
                    'destination_lng' => 'nullable|numeric',
                ]);
            }

            $request->validate($rules);
            
            // Calculate distance if coordinates provided
            $distance = null;
            if ($request->origin_lat && $request->origin_lng && $request->destination_lat && $request->destination_lng) {
                $distance = $this->pricingService->haversineDistance(
                    $request->origin_lat,
                    $request->origin_lng,
                    $request->destination_lat,
                    $request->destination_lng
                );
            }

            $route = $service->routes()->create(array_merge(
                $request->all(),
                ['distance_km' => $distance]
            ));

            return ResponseHelper::success($route, 'Route created successfully', 201);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create route: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update route
     */
    public function update(Request $request, $id)
    {
        try {
            // Find route belonging to seller's service
            $route = \App\Models\Route::whereHas('service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($id);

            $request->validate([
                'origin_name' => 'sometimes|string|max:255',
                'destination_name' => 'sometimes|string|max:255',
                'fixed_price' => 'nullable|numeric|min:0',
                'origin_lat' => 'nullable|numeric',
                'origin_lng' => 'nullable|numeric',
                'destination_lat' => 'nullable|numeric',
                'destination_lng' => 'nullable|numeric',
            ]);

            $data = $request->all();

            // Recalculate distance if coordinates change
            $originLat = $request->origin_lat ?? $route->origin_lat;
            $originLng = $request->origin_lng ?? $route->origin_lng;
            $destLat = $request->destination_lat ?? $route->destination_lat;
            $destLng = $request->destination_lng ?? $route->destination_lng;

            if ($originLat && $originLng && $destLat && $destLng) {
                $data['distance_km'] = $this->pricingService->haversineDistance(
                    $originLat, $originLng, $destLat, $destLng
                );
            }

            $route->update($data);

            return ResponseHelper::success($route, 'Route updated successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to update route: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete route
     */
    public function destroy(Request $request, $id)
    {
        try {
            $route = \App\Models\Route::whereHas('service', function($query) use ($request) {
                $query->where('seller_id', $request->user()->seller->id);
            })->findOrFail($id);
            
            if ($route->schedules()->whereHas('bookings')->exists()) {
                return ResponseHelper::error('Route has active bookings and cannot be deleted', 400);
            }

            $route->delete();

            return ResponseHelper::success(null, 'Route deleted successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to delete route: ' . $e->getMessage(), 500);
        }
    }
}
