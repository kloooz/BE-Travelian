<?php

namespace App\Http\Controllers\Api;

use OpenApi\Annotations as OA;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravolt\Indonesia\Models\Province;
use App\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Village;

class LocationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/locations/provinces",
     *     tags={"Locations"},
     *     summary="Get all provinces",
     *     @OA\Response(
     *         response=200,
     *         description="List of provinces"
     *     )
     * )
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
     * @OA\Get(
     *     path="/api/locations/cities",
     *     tags={"Locations"},
     *     summary="Get cities",
     *     @OA\Parameter(
     *         name="province_code",
     *         in="query",
     *         description="Filter by province code",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search city name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of cities"
     *     )
     * )
     */
    public function cities(Request $request)
    {
        $query = City::query();

        if ($request->has('province_code')) {
            $query->where('province_code', $request->province_code);
        }

        // Exclude Kepulauan Seribu as requested
        $query->where('name', 'NOT LIKE', '%KEPULAUAN SERIBU%');

        if ($request->has('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }

        // Limit results for autocomplete to avoid massive payload
        $limit = $request->query('limit', 50);
        $cities = $query->limit($limit)->get();

        return response()->json([
            'status' => 'success',
            'data' => $cities
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/locations/districts",
     *     tags={"Locations"},
     *     summary="Get districts",
     *     @OA\Parameter(
     *         name="city_code",
     *         in="query",
     *         description="Filter by city code",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of districts"
     *     )
     * )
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
     * @OA\Get(
     *     path="/api/locations/villages",
     *     tags={"Locations"},
     *     summary="Get villages",
     *     @OA\Parameter(
     *         name="district_code",
     *         in="query",
     *         description="Filter by district code",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of villages"
     *     )
     * )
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
