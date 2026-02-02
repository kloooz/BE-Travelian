<?php

namespace App\Console\Commands;

use App\Mail\BookingExpiredMail;
use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CancelExpiredBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:cancel-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel bookings that have exceeded the payment time limit';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for expired bookings...');

        $expiredBookings = Booking::with(['schedule', 'transaction', 'user'])
            ->where('status', 'PENDING')
            ->where('expired_at', '<', now())
            ->get();

        $count = 0;

        foreach ($expiredBookings as $booking) {
            try {
                DB::transaction(function () use ($booking) {
                    // Update booking status
                    $booking->update(['status' => 'CANCELLED']);

                    // Update transaction status
                    if ($booking->transaction) {
                        $booking->transaction->update(['status' => 'EXPIRED']);
                    }

                    // Release seats
                    $booking->schedule->increment('available_seat', $booking->num_seats);
                });

                // Send email (optional, outside transaction to avoid blocking)
                try {
                    Mail::to($booking->user->email)->send(new BookingExpiredMail($booking));
                } catch (\Exception $e) {
                    Log::error("Failed to send expired email for booking {$booking->id}: " . $e->getMessage());
                }

                $this->info("Cancelled booking ID: {$booking->id}");
                $count++;

            } catch (\Exception $e) {
                Log::error("Failed to cancel booking ID {$booking->id}: " . $e->getMessage());
            }
        }

        $this->info("Cancelled {$count} expired bookings.");
    }
}
