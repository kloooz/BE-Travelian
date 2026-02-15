<?php

use App\Models\City;

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cities = City::whereIn('code', ['1203', '1302', '3273', '3171'])->get();

foreach ($cities as $city) {
    echo "Code: {$city->code} - Name: {$city->name} - Slug: {$city->slug}\n";
}
