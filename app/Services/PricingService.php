<?php

namespace App\Services;

use App\Models\Route;
use App\Models\Service;

class PricingService
{
    /**
     * Calculate price for a booking
     * 
     * @param Route $route
     * @param int $numSeats
     * @param float|null $originLat For DYNAMIC routes
     * @param float|null $originLng For DYNAMIC routes
     * @param float|null $destLat For DYNAMIC routes
     * @param float|null $destLng For DYNAMIC routes
     * @return float
     */
    public function calculatePrice(
        Route $route, 
        int $numSeats,
        ?float $originLat = null,
        ?float $originLng = null,
        ?float $destLat = null,
        ?float $destLng = null
    ): float {
        $service = $route->service;

        if ($service->route_type === 'FIXED') {
            // For FIXED routes, use the predefined fixed price
            return $route->fixed_price * $numSeats;
        }

        // For DYNAMIC routes, calculate using GPS distance
        if (!$originLat || !$originLng || !$destLat || !$destLng) {
            throw new \Exception('GPS coordinates required for DYNAMIC routes');
        }

        $distance = $this->haversineDistance($originLat, $originLng, $destLat, $destLng);
        
        // Apply minimum km rule
        $chargedDistance = max($distance, $service->minimum_km ?? 0);
        
        // Calculate total price: (base_price + (distance * price_per_km)) * num_seats
        $pricePerSeat = $service->base_price + ($chargedDistance * $service->price_per_km);
        
        return $pricePerSeat * $numSeats;
    }

    /**
     * Calculate distance between two GPS coordinates using Haversine formula
     * Returns distance in kilometers
     * 
     * @param float $lat1 Origin latitude
     * @param float $lng1 Origin longitude
     * @param float $lat2 Destination latitude
     * @param float $lng2 Destination longitude
     * @return float Distance in kilometers
     */
    public function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        // Convert degrees to radians
        $lat1Rad = deg2rad($lat1);
        $lng1Rad = deg2rad($lng1);
        $lat2Rad = deg2rad($lat2);
        $lng2Rad = deg2rad($lng2);

        // Calculate differences
        $latDiff = $lat2Rad - $lat1Rad;
        $lngDiff = $lng2Rad - $lng1Rad;

        // Haversine formula
        $a = sin($latDiff / 2) * sin($latDiff / 2) +
             cos($lat1Rad) * cos($lat2Rad) *
             sin($lngDiff / 2) * sin($lngDiff / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        $distance = $earthRadius * $c;

        return round($distance, 2);
    }
}
