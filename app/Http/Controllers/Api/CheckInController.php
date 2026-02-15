<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    /**
     * Validate ticket for check-in
     */
    public function validateTicket(Request $request)
    {
        $request->validate([
            'ticket_code' => 'nullable|string',
            'booking_code' => 'nullable|string',
        ]);

        if (!$request->ticket_code && !$request->booking_code) {
             return ResponseHelper::error('Please provide a Ticket Code or Booking Code.', 400);
        }

        try {
            if ($request->ticket_code) {
                 $ticket = Ticket::with(['booking.user', 'booking.schedule.route.service'])
                    ->where('ticket_code', $request->ticket_code)
                    ->first();
                 
                 if (!$ticket) {
                     return ResponseHelper::error('Kode tiket tidak ditemukan.', 404);
                 }
            } else {
                 $booking = \App\Models\Booking::where('booking_code', $request->booking_code)->first();
                 
                 if (!$booking) {
                     return ResponseHelper::error('Kode booking tidak ditemukan.', 404);
                 }

                 if (!$booking->ticket) {
                      return ResponseHelper::error('Tiket belum tersedia untuk booking ini.', 404);
                 }
                 
                 $ticket = Ticket::with(['booking.user', 'booking.schedule.route.service'])
                    ->where('id', $booking->ticket->id)
                    ->first();

                 if (!$ticket) {
                     return ResponseHelper::error('Tiket tidak ditemukan.', 404);
                 }
            }

            // Check if ticket status is ACTIVE
            if ($ticket->status === 'USED') {
                return ResponseHelper::error('Tiket ini sudah pernah digunakan untuk check-in.', 400);
            }

            if (!$ticket->canBeUsed()) {
                return ResponseHelper::error('Tiket tidak valid atau sudah dibatalkan.', 400);
            }

            // Relaxed timing for better flexibility (useful for demo and late check-ins)
            /* 
            $departureTime = $ticket->booking->schedule->departure_time;
            if (now()->diffInHours($departureTime, false) > 24) {
                return ResponseHelper::error('Check-in not open yet. Please check in within 24 hours of departure.', 400);
            }

            if (now()->gt($departureTime)) {
                return ResponseHelper::error('Departure time has passed.', 400);
            }
            */

            // Mark ticket as USED
            $ticket->markAsUsed();

            return ResponseHelper::success([
                'booking_code' => $ticket->booking->booking_code,
                'traveler_name' => $ticket->booking->traveler_name ?? $ticket->booking->user?->name,
                'traveler_nik' => $ticket->booking->traveler_nik,
                'num_seats' => $ticket->booking->num_seats,
                'schedule' => [
                    'date' => $ticket->booking->schedule->departure_time->format('Y-m-d'),
                    'departure_time' => $ticket->booking->schedule->departure_time->format('H:i'),
                    'arrival_time' => $ticket->booking->schedule->arrival_time->format('H:i'),
                    'route' => [
                        'origin_name' => $ticket->booking->schedule->route->origin_name,
                        'destination_name' => $ticket->booking->schedule->route->destination_name,
                        'service' => [
                            'service_name' => $ticket->booking->schedule->route->service->service_name,
                        ]
                    ]
                ]
            ], 'Check-in berhasil! Selamat menikmati perjalanan.');

        } catch (\Exception $e) {
            \Log::error('Check-in error: ' . $e->getMessage());
            return ResponseHelper::error('Gagal melakukan check-in. Silakan coba lagi nanti.', 500);
        }
    }
}
