<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public Ticket $ticket;
    private TicketService $ticketService;

    /**
     * Create a new message instance.
     */
    public function __construct(Booking $booking, Ticket $ticket)
    {
        $this->booking = $booking;
        $this->ticket = $ticket;
        $this->ticketService = new TicketService();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Successful - Your E-Ticket',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-success',
            with: [
                'booking' => $this->booking,
                'ticket' => $this->ticket,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->ticketService->getPDFFullPath($this->ticket))
                ->as($this->ticket->ticket_code . '.pdf')
                ->withMime('application/pdf'),
            
            Attachment::fromPath($this->ticketService->getQRCodeFullPath($this->ticket))
                ->as($this->ticket->ticket_code . '-qr.png')
                ->withMime('image/png'),
        ];
    }
}
