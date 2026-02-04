<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Village;

class LocationController extends Controller
{
    /**
     * Get all provinces
     */
    public function provinces()
    {
        $provinces = Province::all();
        return response()->json([
            'status' => 'success',
            'data' => $provinces
        ]);
    }

    /**
     * Get cities, optionally filtered by province_code
     */
    public function cities(Request $request)
    {
        $query = City::query();

        if ($request->has('province_code')) {
            $query->where('province_code', $request->province_code);
        }

        $cities = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $cities
        ]);
    }

    /**
     * Get districts, optionally filtered by city_code
     */
    public function districts(Request $request)
    {
        $query = District::query();

        if ($request->has('city_code')) {
            $query->where('city_code', $request->city_code);
        }

        $districts = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $districts
        ]);
    }

    /**
     * Get villages, optionally filtered by district_code
     */
    public function villages(Request $request)
    {
        $query = Village::query();

        if ($request->has('district_code')) {
            $query->where('district_code', $request->district_code);
        }

        $villages = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $villages
        ]);
    }
}
