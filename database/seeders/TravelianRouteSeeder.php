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
        // Create Service (Idempotent)
        $service = Service::firstOrCreate(
            ['service_name' => 'Travelian SHUTTLE'],
            [
                'vehicle_type' => 'SHUTTLE_CAR',
                'route_type' => 'FIXED',
                'base_price' => 0, // Prices are on routes
                'description' => 'Premium shuttle service Bandung - Jakarta',
                'is_active' => true,
            ]
        );

        $routes = [
            // From Buah Batu (Bandung)
            ['origin' => 'Buah Batu', 'destination' => 'Grogol', 'price' => 85000],
            ['origin' => 'Buah Batu', 'destination' => 'Kelapa Gading', 'price' => 99000],
            ['origin' => 'Buah Batu', 'destination' => 'Rasuna Said', 'price' => 113000],
            ['origin' => 'Buah Batu', 'destination' => 'Rawamangun', 'price' => 85000],
            ['origin' => 'Buah Batu', 'destination' => 'Rawasari', 'price' => 109000],
            ['origin' => 'Buah Batu', 'destination' => 'Slipi', 'price' => 95000],
            ['origin' => 'Buah Batu', 'destination' => 'Melawai', 'price' => 90000],
            ['origin' => 'Buah Batu', 'destination' => 'Tebet', 'price' => 84999],

            // From Cimareme (Bandung)
            ['origin' => 'Cimareme', 'destination' => 'Sarinah', 'price' => 74999],
            ['origin' => 'Cimareme', 'destination' => 'Tebet', 'price' => 74999],
            ['origin' => 'Cimareme', 'destination' => 'Rasuna Said', 'price' => 95000],

            // From Surapati 2 (Bandung)
            ['origin' => 'Surapati 2', 'destination' => 'Slipi', 'price' => 64999],
            ['origin' => 'Surapati 2', 'destination' => 'Sarinah', 'price' => 64999],
            ['origin' => 'Surapati 2', 'destination' => 'Melawai', 'price' => 76999],
            ['origin' => 'Surapati 2', 'destination' => 'Tebet', 'price' => 64999],
            
            // Return Routes (Jakarta -> Bandung)
            ['origin' => 'Grogol', 'destination' => 'Buah Batu', 'price' => 85000],
            ['origin' => 'Kelapa Gading', 'destination' => 'Buah Batu', 'price' => 99000],
            ['origin' => 'Rasuna Said', 'destination' => 'Buah Batu', 'price' => 113000],
            ['origin' => 'Slipi', 'destination' => 'Surapati 2', 'price' => 64999],
            ['origin' => 'Sarinah', 'destination' => 'Cimareme', 'price' => 74999],

            // Surabaya (3578) <-> Malang (3573)
            ['origin' => 'Surabaya (Bungurasih)', 'destination' => 'Malang (Arjosari)', 'price' => 45000],
            ['origin' => 'Malang (Arjosari)', 'destination' => 'Surabaya (Bungurasih)', 'price' => 45000],

            // Semarang (3374) <-> Solo (3372)
            ['origin' => 'Semarang (Simpang Lima)', 'destination' => 'Solo (Balapan)', 'price' => 60000],
            ['origin' => 'Solo (Balapan)', 'destination' => 'Semarang (Simpang Lima)', 'price' => 60000],
        ];

        $getCityCode = function ($location) {
            $map = [
                'Buah Batu' => '3273', // Bandung
                'Cimareme' => '3273', // Bandung (simplified)
                'Surapati 2' => '3273', // Bandung
                'Grogol' => '3173', // West Jakarta
                'Kelapa Gading' => '3172', // North Jakarta
                'Rasuna Said' => '3174', // South Jakarta
                'Rawamangun' => '3175', // East Jakarta
                'Rawasari' => '3171', // Central Jakarta
                'Slipi' => '3173', // West Jakarta
                'Melawai' => '3174', // South Jakarta
                'Tebet' => '3174', // South Jakarta
                'Sarinah' => '3171', // Central Jakarta
                'Surabaya (Bungurasih)' => '3578', // Surabaya
                'Malang (Arjosari)' => '3573', // Malang
                'Semarang (Simpang Lima)' => '3374', // Semarang
                'Solo (Balapan)' => '3372', // Surakarta/Solo
            ];
            return $map[$location] ?? '3273';
        };

        foreach ($routes as $route) {
            $originCode = $getCityCode($route['origin']);
            $destCode = $getCityCode($route['destination']);
            
            // Use updateOrCreate to ensure existing routes get updated with city codes
            Route::updateOrCreate(
                [
                    'service_id' => $service->id,
                    'origin_name' => $route['origin'],
                    'destination_name' => $route['destination'],
                ],
                [
                    'origin_city_code' => $originCode,
                    'destination_city_code' => $destCode,
                    'fixed_price' => $route['price'],
                    'distance_km' => 150.00,
                    'origin_lat' => -6.917464, 
                    'origin_lng' => 107.619123,
                    'destination_lat' => -6.208763, 
                    'destination_lng' => 106.845599,
                ]
            );
        }

        // Now update all routes to ensure they have city codes
        $allRoutes = Route::whereNull('origin_city_code')->orWhereNull('destination_city_code')->get();
        foreach ($allRoutes as $r) {
            $r->update([
                'origin_city_code' => $getCityCode($r->origin_name),
                'destination_city_code' => $getCityCode($r->destination_name),
            ]);
        }

        // Create schedules for all routes
        $allRoutes = Route::all();
        foreach ($allRoutes as $newRoute) {
            for ($i = 0; $i < 7; $i++) {
                foreach (['08:00', '10:00', '14:00', '16:00', '19:00'] as $time) {
                    $depTime = now()->addDays($i)->setTime(...explode(':', $time));
                    
                    $exists = \App\Models\Schedule::where('route_id', $newRoute->id)
                        ->where('departure_time', $depTime)
                        ->exists();

                    if (!$exists) {
                        \App\Models\Schedule::create([
                            'route_id' => $newRoute->id,
                            'departure_time' => $depTime,
                            'arrival_time' => (clone $depTime)->addHours(3),
                            'available_seat' => 10,
                            'is_active' => true,
                        ]);
                    }
                }
            }
        }
    }
}
