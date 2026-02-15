<?php

use App\Models\Schedule;
use App\Models\Route;

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Routes: " . Route::count() . "\n";
echo "Schedules: " . Schedule::count() . "\n";
