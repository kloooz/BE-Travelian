<?php

namespace App\Http\Controllers\Api\Admin;

use OpenApi\Annotations as OA;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/services",
     *     tags={"Admin Services"},
     *     summary="List All Services",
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
     *         description="List of services"
     *     )
     * )
     */
    public function index(Request $request)
    {
        try {
            $services = Service::withCount('routes')
                ->latest()
                ->paginate(10);

            return ResponseHelper::success($services);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch services: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/services",
     *     tags={"Admin Services"},
     *     summary="Create New Service",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"service_name", "vehicle_type", "route_type", "base_price", "default_seat"},
     *             @OA\Property(property="service_name", type="string", example="Executive Shuttle"),
     *             @OA\Property(property="vehicle_type", type="string", enum={"TRAIN", "FLIGHT", "SHUTTLE_CAR", "BUS"}, example="SHUTTLE_CAR"),
     *             @OA\Property(property="route_type", type="string", enum={"FIXED", "DYNAMIC"}, example="FIXED"),
     *             @OA\Property(property="base_price", type="number", example=150000),
     *             @OA\Property(property="price_per_km", type="number", example=5000),
     *             @OA\Property(property="minimum_km", type="number", example=10),
     *             @OA\Property(property="default_seat", type="integer", example=10),
     *             @OA\Property(property="description", type="string", example="Comfortable ride")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Service created successfully"
     *     )
     * )
     */
    public function store(Request $request)
    {
        $request->validate([
            'service_name' => 'required|string|max:255',
            'vehicle_type' => ['required', Rule::in(['TRAIN', 'FLIGHT', 'SHUTTLE_CAR', 'BUS'])],
            'route_type' => ['required', Rule::in(['FIXED', 'DYNAMIC'])],
            'base_price' => 'required|numeric|min:0',
            'price_per_km' => 'nullable|required_if:route_type,DYNAMIC|numeric|min:0',
            'minimum_km' => 'nullable|required_if:route_type,DYNAMIC|numeric|min:0',
            'default_seat' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        try {
            $service = Service::create($request->all());

            return ResponseHelper::success($service, 'Service created successfully', 201);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create service: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/services/{id}",
     *     tags={"Admin Services"},
     *     summary="Get Service Details",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Service ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Service details"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found"
     *     )
     * )
     */
    public function show(Request $request, $id)
    {
        try {
            $service = Service::with(['routes.schedules'])->findOrFail($id);

            return ResponseHelper::success($service);
        } catch (\Exception $e) {
            return ResponseHelper::error('Service not found', 404);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/admin/services/{id}",
     *     tags={"Admin Services"},
     *     summary="Update Service",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Service ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="service_name", type="string", example="Executive Shuttle XL"),
     *             @OA\Property(property="base_price", type="number", example=160000),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Service updated successfully"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'service_name' => 'sometimes|string|max:255',
            'vehicle_type' => ['sometimes', Rule::in(['TRAIN', 'FLIGHT', 'SHUTTLE_CAR', 'BUS'])],
            'route_type' => ['sometimes', Rule::in(['FIXED', 'DYNAMIC'])],
            'base_price' => 'sometimes|numeric|min:0',
            'price_per_km' => 'nullable|numeric|min:0',
            'minimum_km' => 'nullable|numeric|min:0',
            'default_seat' => 'sometimes|integer|min:1',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        try {
            $service = Service::findOrFail($id);
            
            // Validate conditional rules if fields are present
            if ($request->has('route_type') && $request->route_type === 'DYNAMIC') {
                if (!$request->price_per_km && !$service->price_per_km) {
                    return ResponseHelper::error('price_per_km is required for DYNAMIC routes', 422);
                }
            }

            $service->update($request->all());

            return ResponseHelper::success($service, 'Service updated successfully');
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to update service: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/services/{id}",
     *     tags={"Admin Services"},
     *     summary="Delete Service",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Service ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Service deleted successfully"
     *     )
     * )
     */
    public function destroy(Request $request, $id)
    {
        try {
            $service = Service::findOrFail($id);
            
            // Check if service has bookings
            if ($service->routes()->whereHas('schedules.bookings')->exists()) {
                // Soft delete or deactivate instead
                $service->update(['is_active' => false]);
                return ResponseHelper::success(null, 'Service has active bookings. It has been deactivated instead of deleted.');
            }

            $service->delete();

            return ResponseHelper::success(null, 'Service deleted successfully');
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to delete service: ' . $e->getMessage(), 500);
        }
    }
}
