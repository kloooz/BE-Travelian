<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Service;
use App\Models\Route;
use App\Models\Schedule;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create ADMIN
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@travel.com',
            'password' => Hash::make('password'),
            'role' => 'ADMIN',
            'is_active' => true,
        ]);
        
        UserProfile::create([
            'user_id' => $admin->id,
            'phone' => '08000000000',
            'address' => 'Admin HQ',
        ]);

        // 2. Create BOSS
        $boss = User::create([
            'name' => 'Big Boss',
            'email' => 'boss@travel.com',
            'password' => Hash::make('password'),
            'role' => 'BOSS',
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id' => $boss->id,
            'phone' => '08999999999',
            'address' => 'Boss Office',
        ]);

        // 3. Create USER
        $user = User::create([
            'name' => 'John Traveler',
            'email' => 'john@test.com',
            'password' => Hash::make('password'),
            'role' => 'USER',
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'phone' => '08123456789',
            'address' => 'Jakarta Selatan',
        ]);

        // 4. Create Service (Flight)
        $service1 = Service::create([
            'service_name' => 'Executive Class Flight',
            'vehicle_type' => 'FLIGHT',
            'route_type' => 'FIXED',
            'base_price' => 1500000,
            'default_seat' => 100,
            'description' => 'Luxury flight experience',
        ]);

        // 5. Create Route (Fixed)
        $route1 = Route::create([
            'service_id' => $service1->id,
            'origin_name' => 'Jakarta (CGK)',
            'origin_lat' => -6.125556,
            'origin_lng' => 106.655831,
            'destination_name' => 'Bali (DPS)',
            'destination_lat' => -8.748169,
            'destination_lng' => 115.167172,
            'distance_km' => 980,
            'fixed_price' => 1500000,
        ]);

        // 6. Create Schedule
        Schedule::create([
            'route_id' => $route1->id,
            'departure_time' => now()->addDays(1)->setTime(10, 0),
            'arrival_time' => now()->addDays(1)->setTime(12, 50),
            'available_seat' => 100,
        ]);

        // 7. Create Service (Dynamic Shuttle)
        $service2 = Service::create([
            'service_name' => 'Premium Shuttle',
            'vehicle_type' => 'SHUTTLE_CAR',
            'route_type' => 'DYNAMIC',
            'base_price' => 50000, 
            'price_per_km' => 10000,
            'minimum_km' => 5,
            'default_seat' => 6,
            'description' => 'Door to door service',
        ]);

        $route2 = Route::create([
            'service_id' => $service2->id,
            'origin_name' => 'Anywhere in Jakarta',
            'destination_name' => 'Anywhere in Jakarta',
        ]);

        Schedule::create([
            'route_id' => $route2->id,
            'departure_time' => now()->addDays(1)->setTime(8, 0),
            'arrival_time' => now()->addDays(1)->setTime(20, 0),
            'available_seat' => 6,
        ]);

        $this->call(TravelianRouteSeeder::class);
    }
}
