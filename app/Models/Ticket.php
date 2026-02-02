<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'ticket_code',
        'qr_code_path',
        'pdf_path',
        'issued_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Check if ticket can be used for check-in
     */
    public function canBeUsed(): bool
    {
        return $this->status === 'ACTIVE';
    }

    /**
     * Mark ticket as used
     */
    public function markAsUsed(): void
    {
        $this->update(['status' => 'USED']);
    }
}
