<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\City;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Truncate tables to ensure clean data
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        \App\Models\Transaction::truncate();
        \App\Models\Booking::truncate();
        Schedule::truncate();
        Route::truncate();
        Service::truncate();
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Get Cities
        $cities = [
            'jakarta' => City::where('slug', 'jakarta')->first(),
            'bandung' => City::where('slug', 'bandung')->first(),
            'surabaya' => City::where('slug', 'surabaya')->first(),
            'malang' => City::where('slug', 'malang')->first(),
            'semarang' => City::where('slug', 'semarang')->first(),
            'solo' => City::where('slug', 'solo')->first(),
        ];

        // Ensure all cities exist
        foreach ($cities as $slug => $city) {
            if (!$city) {
                // $this->command->error("City with slug '{$slug}' not found. Please run CitySeeder first.");
                // return;
                // Soft fail or just continue
            }
        }

        // Add specific cities requested (1203 & 1302)
        $city1203 = City::where('code', '1203')->first();
        $city1302 = City::where('code', '1302')->first();

        if ($city1203 && $city1302) {
            $cities['custom_origin'] = $city1203;
            $cities['custom_dest'] = $city1302;
            
            $this->command->info("Found custom cities: {$city1203->name} ({$city1203->code}) and {$city1302->name} ({$city1302->code})");
        }

        // 2. Create Single Service "Travelian"
        $travelianService = Service::firstOrCreate(
            ['service_name' => 'Travelian'],
            [
                'vehicle_type' => 'SHUTTLE_CAR',
                'route_type' => 'FIXED',
                'base_price' => 100000,
                'price_per_km' => 500,
                'minimum_km' => 10,
                'default_seat' => 10,
                'description' => 'Premium Travel Service',
                'is_active' => true,
            ]
        );

        // 3. Define Routes to Create
        $routeConfigs = [
            // Jakarta <-> Bandung
            ['origin' => 'jakarta', 'dest' => 'bandung', 'price' => 110000, 'distance' => 150],
            ['origin' => 'bandung', 'dest' => 'jakarta', 'price' => 110000, 'distance' => 150],
            
            // Surabaya <-> Malang
            ['origin' => 'surabaya', 'dest' => 'malang', 'price' => 45000, 'distance' => 95],
            ['origin' => 'malang', 'dest' => 'surabaya', 'price' => 45000, 'distance' => 95],

            // Semarang <-> Solo
            ['origin' => 'semarang', 'dest' => 'solo', 'price' => 60000, 'distance' => 105],
            ['origin' => 'solo', 'dest' => 'semarang', 'price' => 60000, 'distance' => 105],
        ];

        // Add custom route if cities exist (1203 <-> 1302)
        if (isset($cities['custom_origin']) && isset($cities['custom_dest'])) {
            $this->command->info("Adding requested route: {$cities['custom_origin']->name} <-> {$cities['custom_dest']->name}");
            $routeConfigs[] = ['origin' => 'custom_origin', 'dest' => 'custom_dest', 'price' => 150000, 'distance' => 300];
            $routeConfigs[] = ['origin' => 'custom_dest', 'dest' => 'custom_origin', 'price' => 150000, 'distance' => 300];
        }

        $this->command->info('Creating Routes and Schedules for Travelian (30 Days)...');

        $scheduleData = [];
        $batchSize = 500;

        // 4. Loop Routes and Create Schedules
        foreach ($routeConfigs as $config) {
            $origin = $cities[$config['origin']];
            $dest = $cities[$config['dest']];

            // Create Route for Travelian
            $route = Route::firstOrCreate(
                [
                    'service_id' => $travelianService->id,
                    'origin_city_code' => $origin->code,
                    'destination_city_code' => $dest->code,
                ],
                [
                    'origin_name' => $origin->name,
                    'destination_name' => $dest->name,
                    'distance_km' => $config['distance'],
                    'fixed_price' => $config['price'],
                ]
            );

            // Create Schedules for next 30 days
            $startDate = Carbon::now();
            $endDate = Carbon::now()->addDays(30);

            // Frequent times for popular routes
            $times = [
                '05:00', '06:00', '07:00', '08:00', '09:00', '10:00', 
                '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', 
                '18:30', '19:00', '20:00', '21:00'
            ];

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                foreach ($times as $time) {
                    $departure = $date->copy()->setTimeFromTimeString($time);
                    $arrival = $departure->copy()->addMinutes(($config['distance'] / 60) * 60 + 30); // Rough estimation

                    $scheduleData[] = [
                        'route_id' => $route->id,
                        'departure_time' => $departure,
                        'arrival_time' => $arrival, // Pre-calculate arrival
                        'available_seat' => $travelianService->default_seat,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

             // Bulk Insert Schedules if batch size reached
             if (count($scheduleData) >= $batchSize) {
                Schedule::insert($scheduleData);
                $scheduleData = [];
            }
        }
        
        // Insert remaining schedules
        if (!empty($scheduleData)) {
            Schedule::insert($scheduleData);
        }

        $this->command->info('Demo Data Seeded Successfully!');
    }
}
