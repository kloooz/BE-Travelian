<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\Route;

class TravelianRouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Service
        $service = Service::create([
            'service_name' => 'Travelian SHUTTLE',
            'vehicle_type' => 'SHUTTLE_CAR',
            'route_type' => 'FIXED',
            'base_price' => 0, // Prices are on routes
            'description' => 'Premium shuttle service Bandung - Jakarta',
            'is_active' => true,
        ]);

        $routes = [
            // From Buah Batu
            ['origin' => 'Buah Batu', 'destination' => 'Grogol', 'price' => 85000],
            ['origin' => 'Buah Batu', 'destination' => 'Kelapa Gading', 'price' => 99000],
            ['origin' => 'Buah Batu', 'destination' => 'Rasuna Said', 'price' => 113000],
            ['origin' => 'Buah Batu', 'destination' => 'Rawamangun', 'price' => 85000],
            ['origin' => 'Buah Batu', 'destination' => 'Rawasari', 'price' => 109000],
            ['origin' => 'Buah Batu', 'destination' => 'Slipi', 'price' => 95000],
            ['origin' => 'Buah Batu', 'destination' => 'Melawai', 'price' => 90000],
            ['origin' => 'Buah Batu', 'destination' => 'Tebet', 'price' => 84999],

            // From Cimareme
            ['origin' => 'Cimareme', 'destination' => 'Sarinah', 'price' => 74999],
            ['origin' => 'Cimareme', 'destination' => 'Tebet', 'price' => 74999],
            ['origin' => 'Cimareme', 'destination' => 'Rasuna Said', 'price' => 95000],

            // From Moh Toha
            ['origin' => 'Moh Toha', 'destination' => 'Melawai', 'price' => 90000],

            // From Pasteur 2
            ['origin' => 'Pasteur 2', 'destination' => 'Cinere 2', 'price' => 79999],
            ['origin' => 'Pasteur 2', 'destination' => 'Indomaret Plus Fatmawati', 'price' => 79999],
            ['origin' => 'Pasteur 2', 'destination' => 'Lenteng Agung 1', 'price' => 79999],
            ['origin' => 'Pasteur 2', 'destination' => 'Melawai', 'price' => 72999],
            ['origin' => 'Pasteur 2', 'destination' => 'Tebet', 'price' => 72999],

            // From Surapati 2
            ['origin' => 'Surapati 2', 'destination' => 'Slipi', 'price' => 64999],
            ['origin' => 'Surapati 2', 'destination' => 'Sarinah', 'price' => 64999],
            ['origin' => 'Surapati 2', 'destination' => 'Melawai', 'price' => 76999],
            ['origin' => 'Surapati 2', 'destination' => 'Tebet', 'price' => 64999],

            // From Soreang & Kopo
            ['origin' => 'Soreang 2', 'destination' => 'Melawai', 'price' => 85000],
            ['origin' => 'Soreang 2', 'destination' => 'Tebet', 'price' => 85000],
            ['origin' => 'Soreang Kopo BSN 2', 'destination' => 'Melawai', 'price' => 85000],

            // From Cimahi
            ['origin' => 'Cimahi', 'destination' => 'Sarinah', 'price' => 71999],
            ['origin' => 'Cimahi', 'destination' => 'Tebet', 'price' => 71999],
        ];

        foreach ($routes as $route) {
            Route::create([
                'service_id' => $service->id,
                'origin_name' => $route['origin'],
                'destination_name' => $route['destination'],
                'fixed_price' => $route['price'],
                'distance_km' => 150.00, // Dummy distance
                // Lat/Lng can be updated later with dynamic features
                'origin_lat' => -6.917464, // Bandung approx
                'origin_lng' => 107.619123,
                'destination_lat' => -6.208763, // Jakarta approx
                'destination_lng' => 106.845599,
            ]);
        }
    }
}
