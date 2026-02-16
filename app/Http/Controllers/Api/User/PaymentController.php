<?php

namespace App\Http\Controllers\Api\User;

use OpenApi\Annotations as OA;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Mail\PaymentSuccessMail;
use App\Models\Booking;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    private TicketService $ticketService;

    public function __construct(TicketService $ticketService)
    {
        $this->ticketService = $ticketService;
    }

    /**
     * @OA\Post(
     *     path="/api/payments/{bookingId}",
     *     tags={"Payments"},
     *     summary="Process Payment (Mock)",
     *     description="Simulates a payment process. Always succeeds.",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="bookingId",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="booking", type="object"),
     *             @OA\Property(property="ticket", type="object"),
     *             @OA\Property(property="qr_code_url", type="string"),
     *             @OA\Property(property="pdf_url", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid booking status or expired"
     *     )
     * )
     */
    public function process(Request $request, $bookingId)
    {
        try {
            DB::beginTransaction();

            // Find booking with transaction
            $booking = Booking::with(['transaction', 'schedule.route.service', 'user'])
                ->lockForUpdate()
                ->findOrFail($bookingId);

            // Check booking status
            if ($booking->status !== 'PENDING') {
                DB::rollBack();
                return ResponseHelper::error('Booking is not pending payment', 400);
            }

            // Check if booking is expired
            if ($booking->isExpired()) {
                DB::rollBack();
                return ResponseHelper::error('Booking has expired. Payment deadline was ' . $booking->expired_at->format('d M Y H:i'), 400);
            }

            // Update transaction status (MOCK payment always succeeds)
            $booking->transaction->update([
                'status' => 'SUCCESS',
                'paid_at' => now(),
            ]);

            // Update booking status
            $booking->update(['status' => 'PAID']);

            // Generate ticket (QR code + PDF)
            $ticket = $this->ticketService->generateTicket($booking);

            DB::commit();

            // Load fresh data with ticket
            $booking->load(['ticket', 'schedule.route.service', 'user.userProfile']);

            // Send payment success email with PDF and QR code attachments
            try {
                $recipientEmail = $booking->traveler_email ?? $booking->user?->email;
                if ($recipientEmail) {
                    Mail::to($recipientEmail)->send(new PaymentSuccessMail($booking, $ticket));
                }
            } catch (\Exception $e) {
                // Log email error but don't fail the payment
                \Log::error('Failed to send payment success email: ' . $e->getMessage());
            }

            return ResponseHelper::success([
                'booking' => $booking,
                'ticket' => $ticket,
                'qr_code_url' => $this->ticketService->getQRCodeUrl($ticket),
                'pdf_url' => $this->ticketService->getPDFUrl($ticket),
            ], 'Payment successful! Your e-ticket has been generated.');

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Payment failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/payments/{bookingId}",
     *     tags={"Payments"},
     *     summary="Get Payment Status",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="bookingId",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Status Details"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Error"
     *     )
     * )
     */
    public function status(Request $request, $bookingId)
    {
        try {
            $booking = Booking::with(['transaction', 'ticket'])
                ->findOrFail($bookingId);

            $data = [
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'total_price' => $booking->total_price,
                'expired_at' => $booking->expired_at,
                'is_expired' => $booking->isExpired(),
                'transaction' => $booking->transaction,
            ];

            if ($booking->ticket) {
                $data['ticket'] = $booking->ticket;
                $data['qr_code_url'] = $this->ticketService->getQRCodeUrl($booking->ticket);
                $data['pdf_url'] = $this->ticketService->getPDFUrl($booking->ticket);
            }

            return ResponseHelper::success($data);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to get payment status: ' . $e->getMessage(), 500);
        }
    }
}
