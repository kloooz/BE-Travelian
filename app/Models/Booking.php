<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'schedule_id',
        'booking_code',
        'num_seats',
        'seats',
        'passengers', // Added
        'traveler_name',
        'traveler_email',
        'traveler_phone',
        'traveler_nik',
        'total_price',
        'status',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'expired_at' => 'datetime',
            'seats' => 'array',
            'passengers' => 'array', // Added
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function ticket()
    {
        return $this->hasOne(Ticket::class);
    }

    /**
     * Check if booking is expired
     */
    public function isExpired(): bool
    {
        return now()->greaterThan($this->expired_at);
    }

    /**
     * Check if booking can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['PENDING', 'PAID']);
    }

    /**
     * Check if booking can be refunded
     */
    public function canBeRefunded(): bool
    {
        return $this->status === 'PAID' && 
               $this->ticket && 
               $this->ticket->status === 'ACTIVE';
    }
}
