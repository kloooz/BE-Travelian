<?php

use App\Models\City;

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = City::count();
echo "Total Cities: " . $count . "\n";

if ($count > 0) {
    echo "First 5: \n";
    $cities = City::limit(5)->get();
    foreach ($cities as $city) {
        echo "- [{$city->code}] {$city->name}\n";
    }
}
