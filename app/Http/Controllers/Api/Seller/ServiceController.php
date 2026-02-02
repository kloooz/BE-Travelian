<?php

namespace App\Http\Controllers\Api\Seller;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    /**
     * List all services for the authenticated seller
     */
    public function index(Request $request)
    {
        try {
            $services = $request->user()->seller->services()
                ->withCount('routes')
                ->latest()
                ->paginate(10);

            return ResponseHelper::success($services);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch services: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create a new service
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
            $service = $request->user()->seller->services()->create($request->all());

            return ResponseHelper::success($service, 'Service created successfully', 201);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create service: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Show service details
     */
    public function show(Request $request, $id)
    {
        try {
            $service = $request->user()->seller->services()
                ->with(['routes.schedules'])
                ->findOrFail($id);

            return ResponseHelper::success($service);
        } catch (\Exception $e) {
            return ResponseHelper::error('Service not found', 404);
        }
    }

    /**
     * Update service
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
            $service = $request->user()->seller->services()->findOrFail($id);
            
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
     * Delete service
     */
    public function destroy(Request $request, $id)
    {
        try {
            $service = $request->user()->seller->services()->findOrFail($id);
            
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
