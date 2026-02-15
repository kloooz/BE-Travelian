<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            'KOTA ADMINISTRASI JAKARTA PUSAT' => 'jakarta',
            'KOTA ADMINISTRASI JAKARTA SELATAN' => 'jakarta-selatan',
            'KOTA ADMINISTRASI JAKARTA BARAT' => 'jakarta-barat',
            'KOTA ADMINISTRASI JAKARTA TIMUR' => 'jakarta-timur',
            'KOTA ADMINISTRASI JAKARTA UTARA' => 'jakarta-utara',
            'KOTA BANDUNG' => 'bandung',
            'KOTA SURABAYA' => 'surabaya',
            'KOTA MALANG' => 'malang',
            'KOTA YOGYAKARTA' => 'yogyakarta',
            'KOTA SEMARANG' => 'semarang',
            'KOTA SURAKARTA' => 'solo',
            'KOTA DENPASAR' => 'denpasar',
            'KABUPATEN BANYUWANGI' => 'banyuwangi',
        ];

        foreach ($cities as $cityName => $slug) {
            $city = City::where('name', $cityName)->first();
            
            if ($city) {
                $city->update(['slug' => $slug]);
                $this->command->info("Updated slug for {$cityName} to {$slug}");
            } else {
                $this->command->warn("City {$cityName} not found.");
            }
        }
    }
}
