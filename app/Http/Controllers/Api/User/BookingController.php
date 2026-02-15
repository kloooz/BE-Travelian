<?php

namespace App\Http\Controllers\Api\User;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Mail\BookingPendingMail;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    private PricingService $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * Create a new booking
     */
    public function store(Request $request)
    {
        $request->validate([
            'schedule_id' => 'required|exists:schedules,id',
            'num_seats' => 'required|integer|min:1',
            'seats' => 'nullable|array',
            'seats.*' => 'integer',
            'passengers' => 'nullable|array', // Added validation
            'passengers.*.name' => 'required_with:passengers|string|max:255',
            'passengers.*.seatNumber' => 'required_with:passengers|integer',
            'traveler_name' => 'required|string|max:255',
            'traveler_email' => 'required|email|max:255',
            'traveler_phone' => 'required|string|max:20',
            'traveler_nik' => 'required|string|size:16',
            // For DYNAMIC routes
            'origin_lat' => 'nullable|numeric',
            'origin_lng' => 'nullable|numeric',
            'destination_lat' => 'nullable|numeric',
            'destination_lng' => 'nullable|numeric',
        ]);

        try {
            DB::beginTransaction();

            // Lock schedule to prevent race condition
            $schedule = Schedule::with(['route.service'])
                ->lockForUpdate()
                ->findOrFail($request->schedule_id);

            // Check if schedule is active
            if (!$schedule->is_active) {
                DB::rollBack();
                return ResponseHelper::error('Schedule is not active', 400);
            }

            // Check seat availability (Count)
            if ($schedule->available_seat < $request->num_seats) {
                DB::rollBack();
                return ResponseHelper::error(
                    'Not enough seats available. Only ' . $schedule->available_seat . ' seats left.',
                    400
                );
            }

            // Check specific seat availability (Collision Detection)
            if ($request->has('seats') && !empty($request->seats)) {
                $takenSeats = Booking::where('schedule_id', $schedule->id)
                    ->whereIn('status', ['PENDING', 'PAID', 'CONFIRMED'])
                    ->whereNotNull('seats')
                    ->get()
                    ->pluck('seats')
                    ->flatten()
                    ->toArray();

                $requestedSeats = $request->seats;
                $conflictingSeats = array_intersect($requestedSeats, $takenSeats);

                if (!empty($conflictingSeats)) {
                    DB::rollBack();
                    return ResponseHelper::error(
                        'Seats ' . implode(', ', $conflictingSeats) . ' are already taken.',
                        400
                    );
                }
            }

            // Recalculate price on backend (NEVER trust frontend)
            $totalPrice = $this->pricingService->calculatePrice(
                $schedule->route,
                $request->num_seats,
                $request->origin_lat,
                $request->origin_lng,
                $request->destination_lat,
                $request->destination_lng
            );

            // Generate unique booking code
            $bookingCode = $this->generateBookingCode();

            // Create booking
            $booking = Booking::create([
                'user_id' => auth('sanctum')->id() ?? $request->user()?->id,
                'schedule_id' => $schedule->id,
                'booking_code' => $bookingCode,
                'num_seats' => $request->num_seats,
                'seats' => $request->seats,
                'passengers' => $request->passengers, // Added
                'traveler_name' => $request->traveler_name,
                'traveler_email' => $request->traveler_email,
                'traveler_phone' => $request->traveler_phone,
                'traveler_nik' => $request->traveler_nik,
                'total_price' => $totalPrice,
                'status' => 'PENDING',
                'expired_at' => now()->addMinutes(15), // 15-minute payment window
            ]);

            // Decrease available seats immediately
            $schedule->decrement('available_seat', $request->num_seats);

            // Create transaction record
            $transaction = Transaction::create([
                'booking_id' => $booking->id,
                'transaction_code' => $this->generateTransactionCode(),
                'amount' => $totalPrice,
                'payment_method' => 'MOCK',
                'status' => 'PENDING',
            ]);

            DB::commit();

            // Load relationships for response
            $booking->load(['schedule.route.service', 'transaction', 'user']);

            // Send booking pending email
            try {
                $recipientEmail = $booking->traveler_email ?? $booking->user?->email;
                if ($recipientEmail) {
                    Mail::to($recipientEmail)->send(new BookingPendingMail($booking));
                }
            } catch (\Exception $e) {
                // Log email error but don't fail the booking
                \Log::error('Failed to send booking pending email: ' . $e->getMessage());
            }

            return ResponseHelper::success($booking, 'Booking created successfully. Please complete payment within 15 minutes.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Booking failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get user's bookings
     */
    public function index(Request $request)
    {
        try {
            $bookings = Booking::with(['schedule.route.service', 'transaction', 'ticket'])
                ->where('user_id', $request->user()->id)
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            // Add ticket URLs for each booking
            $ticketService = app(\App\Services\TicketService::class);
            foreach ($bookings as $booking) {
                if ($booking->ticket) {
                    $booking->ticket->pdf_url = $ticketService->getPDFUrl($booking->ticket);
                    $booking->ticket->qr_code_url = $ticketService->getQRCodeUrl($booking->ticket);
                }
            }

            return ResponseHelper::success($bookings);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to fetch bookings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get booking details
     */
    public function show(Request $request, $id)
    {
        try {
            $booking = Booking::with([
                'schedule.route.service',
                'schedule.route',
                'transaction',
                'ticket',
                'user.userProfile'
            ])
                ->when(!$request->user()->isAdmin() && !$request->user()->isBoss(), function($q) use ($request) {
                    return $q->where('user_id', $request->user()->id);
                })
                ->findOrFail($id);

            // Add ticket URLs if ticket exists
            if ($booking->ticket) {
                $ticketService = app(\App\Services\TicketService::class);
                $booking->ticket->pdf_url = $ticketService->getPDFUrl($booking->ticket);
                $booking->ticket->qr_code_url = $ticketService->getQRCodeUrl($booking->ticket);
            }

            return ResponseHelper::success($booking);

        } catch (\Exception $e) {
            return ResponseHelper::error('Booking not found', 404);
        }
    }

    /**
     * Cancel booking
     */
    public function cancel(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $booking = Booking::with('schedule')
                ->when(!$request->user()->isAdmin() && !$request->user()->isBoss(), function($q) use ($request) {
                    return $q->where('user_id', $request->user()->id);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            // Check if booking can be cancelled
            if (!$booking->canBeCancelled()) {
                DB::rollBack();
                return ResponseHelper::error('Booking cannot be cancelled', 400);
            }

            // Update booking status
            $booking->update(['status' => 'CANCELLED']);

            // Release seats
            $booking->schedule->increment('available_seat', $booking->num_seats);

            // Update transaction if exists
            if ($booking->transaction) {
                $booking->transaction->update(['status' => 'EXPIRED']);
            }

            DB::commit();

            return ResponseHelper::success($booking->fresh(), 'Booking cancelled successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Failed to cancel booking: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Generate unique booking code
     */
    private function generateBookingCode(): string
    {
        do {
            $code = 'BKG-' . strtoupper(Str::random(10));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }

    /**
     * Generate unique transaction code
     */
    private function generateTransactionCode(): string
    {
        do {
            $code = 'TRX-' . strtoupper(Str::random(10));
        } while (Transaction::where('transaction_code', $code)->exists());

        return $code;
    }
}
