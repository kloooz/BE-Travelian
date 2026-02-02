<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'service_name',
        'vehicle_type',
        'route_type',
        'base_price',
        'price_per_km',
        'minimum_km',
        'default_seat',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price_per_km' => 'decimal:2',
            'minimum_km' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    public function routes()
    {
        return $this->hasMany(Route::class);
    }
}
