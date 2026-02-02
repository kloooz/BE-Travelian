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
            'ticket_code' => 'required|string|exists:tickets,ticket_code',
        ]);

        try {
            $ticket = Ticket::with(['booking.user', 'booking.schedule.route.service'])
                ->where('ticket_code', $request->ticket_code)
                ->firstOrFail();

            // Check if ticket status is ACTIVE
            if (!$ticket->canBeUsed()) {
                $status = $ticket->status;
                $message = $status === 'USED' 
                    ? 'Ticket has already been used.' 
                    : 'Ticket is invalid (Status: ' . $status . ').';
                return ResponseHelper::error($message, 400);
            }

            // Check if travel date is today (optional: enable check-in window)
            // For now, we allow check-in anytime before departure?
            // Let's implement a simple check: Check-in allowed within 24h of departure
            $departureTime = $ticket->booking->schedule->departure_time;
            if (now()->diffInHours($departureTime, false) > 24) {
                return ResponseHelper::error('Check-in not open yet. Please check in within 24 hours of departure.', 400);
            }

            if (now()->gt($departureTime)) {
                return ResponseHelper::error('Departure time has passed.', 400);
            }

            // Mark ticket as USED
            $ticket->markAsUsed();

            return ResponseHelper::success([
                'ticket' => $ticket,
                'passenger' => $ticket->booking->user->name,
                'seat_count' => $ticket->booking->num_seats,
                'service' => $ticket->booking->schedule->route->service->service_name,
                'route' => $ticket->booking->schedule->route->origin_name . ' -> ' . $ticket->booking->schedule->route->destination_name,
            ], 'Check-in successful. Welcome aboard!');

        } catch (\Exception $e) {
            return ResponseHelper::error('Check-in failed: ' . $e->getMessage(), 500);
        }
    }
}
