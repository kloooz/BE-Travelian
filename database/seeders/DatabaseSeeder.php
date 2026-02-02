<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Seller;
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

        // 2. Create SELLER (Airline)
        $seller1 = User::create([
            'name' => 'Garuda Owner',
            'email' => 'garuda@travel.com',
            'password' => Hash::make('password'),
            'role' => 'SELLER',
            'is_active' => true,
        ]);

        $sellerProfile1 = Seller::create([
            'user_id' => $seller1->id,
            'business_name' => 'Garuda Indonesia',
            'business_license' => 'LIC-001',
            'phone' => '021-1234567',
            'address' => 'Jakarta Airport',
            'is_verified' => true,
        ]);

        // 3. Create SELLER (Bus)
        $seller2 = User::create([
            'name' => 'Rosalia Owner',
            'email' => 'rosalia@travel.com',
            'password' => Hash::make('password'),
            'role' => 'SELLER',
            'is_active' => true,
        ]);

        Seller::create([
            'user_id' => $seller2->id,
            'business_name' => 'Rosalia Indah',
            'business_license' => 'LIC-002',
            'phone' => '021-7654321',
            'address' => 'Jakarta Terminal',
            'is_verified' => true,
        ]);

        // 4. Create USER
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

        // 5. Create Service (Flight)
        $service1 = Service::create([
            'seller_id' => $sellerProfile1->id,
            'service_name' => 'Executive Class Flight',
            'vehicle_type' => 'FLIGHT',
            'route_type' => 'FIXED',
            'base_price' => 1500000,
            'default_seat' => 100,
            'description' => 'Luxury flight experience',
        ]);

        // 6. Create Route (Fixed)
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

        // 7. Create Schedule
        Schedule::create([
            'route_id' => $route1->id,
            'departure_time' => now()->addDays(1)->setTime(10, 0),
            'arrival_time' => now()->addDays(1)->setTime(12, 50),
            'available_seat' => 100,
        ]);

        // 8. Create Service (Dynamic Shuttle)
        $service2 = Service::create([
            'seller_id' => $sellerProfile1->id, // Reuse seller for demo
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
    }
}
