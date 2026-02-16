<?php

namespace App\Http\Controllers\Api\User;

use OpenApi\Annotations as OA;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefundController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/bookings/{id}/refund",
     *     tags={"Refunds"},
     *     summary="Request Refund",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Refund processed successfully"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Refund not available"
     *     )
     * )
     */
    public function requestRefund(Request $request, $bookingId)
    {
        try {
            DB::beginTransaction();

            $booking = Booking::with(['ticket', 'transaction', 'schedule'])
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($bookingId);

            // Validate refund eligibility
            if (!$booking->canBeRefunded()) {
                DB::rollBack();
                $reason = 'Booking is not eligible for refund.';
                if ($booking->status !== 'PAID') $reason = 'Booking is not PAID.';
                if (!$booking->ticket) $reason = 'Ticket not found.';
                if ($booking->ticket && $booking->ticket->status === 'USED') $reason = 'Ticket has already been USED.';
                
                return ResponseHelper::error($reason, 400);
            }

            // Perform refund
            $booking->update(['status' => 'REFUNDED']);
            $booking->ticket->update(['status' => 'REFUNDED']);
            $booking->transaction->update(['status' => 'REFUND_SUCCESS']); // Mock refund success

            // Release seats
            $booking->schedule->increment('available_seat', $booking->num_seats);

            DB::commit();

            return ResponseHelper::success($booking->fresh(), 'Refund successful. Funds will be returned to your account.');

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Refund failed: ' . $e->getMessage(), 500);
        }
    }
}
