<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class TicketService
{
    /**
     * Generate ticket with QR code and PDF
     */
    public function generateTicket(Booking $booking): Ticket
    {
        $ticketCode = $this->generateTicketCode();
        
        // Generate QR code
        $qrCodePath = $this->generateQRCode($ticketCode);
        
        // Create ticket record
        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_code' => $ticketCode,
            'qr_code_path' => $qrCodePath,
            'issued_at' => now(),
            'status' => 'ACTIVE',
        ]);

        // Generate PDF
        $pdfPath = $this->generatePDF($ticket);
        
        // Update ticket with PDF path
        $ticket->update(['pdf_path' => $pdfPath]);

        return $ticket->fresh();
    }

    /**
     * Generate unique ticket code
     */
    private function generateTicketCode(): string
    {
        do {
            $code = 'TKT-' . strtoupper(Str::random(10));
        } while (Ticket::where('ticket_code', $code)->exists());

        return $code;
    }

    /**
     * Generate QR code image
     */
    private function generateQRCode(string $ticketCode): string
    {
        $qrCodeImage = QrCode::format('svg')
            ->size(300)
            ->generate($ticketCode);

        $filename = $ticketCode . '.svg';
        $path = 'qrcodes/' . $filename;
        
        Storage::disk('public')->put($path, $qrCodeImage);

        return $path;
    }

    /**
     * Generate PDF ticket
     */
    private function generatePDF(Ticket $ticket): string
    {
        $booking = $ticket->booking()->with([
            'schedule.route.service',
            'schedule.route',
            'user.userProfile'
        ])->first();

        // Get QR code file path (already generated as SVG)
        $qrCodePath = storage_path('app/public/' . $ticket->qr_code_path);
        $qrCodeSvg = file_exists($qrCodePath) ? file_get_contents($qrCodePath) : '';
        $qrCodeBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrCodeSvg);

        $pdf = Pdf::loadView('tickets.ticket-template', [
            'ticket' => $ticket,
            'booking' => $booking,
            'qrCode' => $qrCodeBase64,
        ]);

        $filename = $ticket->ticket_code . '.pdf';
        $path = 'tickets/' . $filename;
        
        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }

    /**
     * Get full URL for QR code
     */
    public function getQRCodeUrl(Ticket $ticket): string
    {
        return Storage::disk('public')->url($ticket->qr_code_path);
    }

    /**
     * Get full URL for PDF
     */
    public function getPDFUrl(Ticket $ticket): string
    {
        return Storage::disk('public')->url($ticket->pdf_path);
    }

    /**
     * Get full path for QR code (for email attachments)
     */
    public function getQRCodeFullPath(Ticket $ticket): string
    {
        return Storage::disk('public')->path($ticket->qr_code_path);
    }

    /**
     * Get full path for PDF (for email attachments)
     */
    public function getPDFFullPath(Ticket $ticket): string
    {
        return Storage::disk('public')->path($ticket->pdf_path);
    }
}
