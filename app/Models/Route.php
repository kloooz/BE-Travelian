<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Route extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'origin_city_code',
        'origin_name',
        'origin_lat',
        'origin_lng',
        'destination_city_code',
        'destination_name',
        'destination_lat',
        'destination_lng',
        'distance_km',
        'fixed_price',
    ];

    protected function casts(): array
    {
        return [
            'origin_lat' => 'decimal:8',
            'origin_lng' => 'decimal:8',
            'destination_lat' => 'decimal:8',
            'destination_lng' => 'decimal:8',
            'distance_km' => 'decimal:2',
            'fixed_price' => 'decimal:2',
        ];
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
