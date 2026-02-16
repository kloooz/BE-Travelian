<?php

namespace App\Http\Controllers\Api\Admin;

use OpenApi\Annotations as OA;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Service;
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
     * @OA\Get(
     *     path="/api/admin/routes",
     *     tags={"Admin Routes"},
     *     summary="List All Routes",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of routes"
     *     )
     * )
     */
    public function getAllRoutes()
    {
        $routes = \App\Models\Route::with(['service', 'schedules'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return ResponseHelper::success($routes);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/services/{serviceId}/routes",
     *     tags={"Admin Routes"},
     *     summary="List Routes by Service",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="serviceId",
     *         in="path",
     *         description="Service ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of routes for service"
     *     )
     * )
     */
    public function index(Request $request, $serviceId)
    {
        try {
            $service = Service::findOrFail($serviceId);
            $routes = $service->routes()->with('schedules')->paginate(10);

            return ResponseHelper::success($routes);
        } catch (\Exception $e) {
            return ResponseHelper::error('Service not found', 404);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/services/{serviceId}/routes",
     *     tags={"Admin Routes"},
     *     summary="Create New Route",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="serviceId",
     *         in="path",
     *         description="Service ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"origin_name", "destination_name"},
     *             @OA\Property(property="origin_name", type="string", example="Jakarta"),
     *             @OA\Property(property="destination_name", type="string", example="Bandung"),
     *             @OA\Property(property="fixed_price", type="number", example=150000),
     *             @OA\Property(property="origin_lat", type="number", format="float"),
     *             @OA\Property(property="origin_lng", type="number", format="float"),
     *             @OA\Property(property="destination_lat", type="number", format="float"),
     *             @OA\Property(property="destination_lng", type="number", format="float"),
     *             @OA\Property(property="distance_km", type="number", example=150)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Route created successfully"
     *     )
     * )
     */
    public function store(Request $request, $serviceId)
    {
        try {
            $service = Service::findOrFail($serviceId);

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
            $distance = $request->distance_km; // Default to manual input
            if ($request->origin_lat && $request->origin_lng && $request->destination_lat && $request->destination_lng) {
                $calculatedDistance = $this->pricingService->haversineDistance(
                    $request->origin_lat,
                    $request->origin_lng,
                    $request->destination_lat,
                    $request->destination_lng
                );
                // Prefer calculated distance if coords exist, or stick to manual if valid
                $distance = $calculatedDistance ?? $distance;
            }

            $routeData = $request->all();
            $routeData['distance_km'] = $distance;

            $route = $service->routes()->create($routeData);

            return ResponseHelper::success($route, 'Route created successfully', 201);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create route: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/admin/routes/{id}",
     *     tags={"Admin Routes"},
     *     summary="Update Route",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="origin_name", type="string"),
     *             @OA\Property(property="destination_name", type="string"),
     *             @OA\Property(property="fixed_price", type="number"),
     *             @OA\Property(property="origin_lat", type="number", format="float"),
     *             @OA\Property(property="origin_lng", type="number", format="float"),
     *             @OA\Property(property="destination_lat", type="number", format="float"),
     *             @OA\Property(property="destination_lng", type="number", format="float")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Route updated successfully"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        try {
            // Find route
            $route = \App\Models\Route::findOrFail($id);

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
     * @OA\Delete(
     *     path="/api/admin/routes/{id}",
     *     tags={"Admin Routes"},
     *     summary="Delete Route",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Route deleted successfully"
     *     )
     * )
     */
    public function destroy(Request $request, $id)
    {
        try {
            $route = \App\Models\Route::findOrFail($id);
            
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
