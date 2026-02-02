<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>E-Ticket - {{ $ticket->ticket_code }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #2c3e50;
        }
        .ticket-info {
            margin-bottom: 20px;
        }
        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .info-label {
            display: table-cell;
            width: 150px;
            font-weight: bold;
            color: #555;
        }
        .info-value {
            display: table-cell;
            color: #000;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 10px;
            color: #2c3e50;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        .qr-code {
            text-align: center;
            margin: 30px 0;
        }
        .qr-code img {
            width: 200px;
            height: 200px;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .important-note {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>E-TICKET</h1>
        <p>Travel Booking Platform</p>
    </div>

    <div class="section-title">Ticket Information</div>
    <div class="ticket-info">
        <div class="info-row">
            <div class="info-label">Ticket Code:</div>
            <div class="info-value">{{ $ticket->ticket_code }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Booking Code:</div>
            <div class="info-value">{{ $booking->booking_code }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Issued Date:</div>
            <div class="info-value">{{ $ticket->issued_at->format('d M Y H:i') }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Status:</div>
            <div class="info-value">{{ $ticket->status }}</div>
        </div>
    </div>

    <div class="section-title">Passenger Information</div>
    <div class="ticket-info">
        <div class="info-row">
            <div class="info-label">Name:</div>
            <div class="info-value">{{ $booking->user->name }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Email:</div>
            <div class="info-value">{{ $booking->user->email }}</div>
        </div>
        @if($booking->user->userProfile && $booking->user->userProfile->phone)
        <div class="info-row">
            <div class="info-label">Phone:</div>
            <div class="info-value">{{ $booking->user->userProfile->phone }}</div>
        </div>
        @endif
    </div>

    <div class="section-title">Travel Details</div>
    <div class="ticket-info">
        <div class="info-row">
            <div class="info-label">Service:</div>
            <div class="info-value">{{ $booking->schedule->route->service->service_name }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Vehicle Type:</div>
            <div class="info-value">{{ $booking->schedule->route->service->vehicle_type }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Route:</div>
            <div class="info-value">{{ $booking->schedule->route->origin_name }} → {{ $booking->schedule->route->destination_name }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Departure:</div>
            <div class="info-value">{{ $booking->schedule->departure_time->format('d M Y H:i') }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Arrival:</div>
            <div class="info-value">{{ $booking->schedule->arrival_time->format('d M Y H:i') }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Number of Seats:</div>
            <div class="info-value">{{ $booking->num_seats }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Total Price:</div>
            <div class="info-value">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="section-title">Provider Information</div>
    <div class="ticket-info">
        <div class="info-row">
            <div class="info-label">Provider:</div>
            <div class="info-value">{{ $booking->schedule->route->service->seller->business_name }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Contact:</div>
            <div class="info-value">{{ $booking->schedule->route->service->seller->phone }}</div>
        </div>
    </div>

    <div class="qr-code">
        <p><strong>Scan this QR code for check-in:</strong></p>
        <img src="{{ storage_path('app/public/' . $ticket->qr_code_path) }}" alt="QR Code">
        <p>{{ $ticket->ticket_code }}</p>
    </div>

    <div class="important-note">
        <strong>Important Notes:</strong>
        <ul style="margin: 5px 0; padding-left: 20px;">
            <li>Please arrive at least 30 minutes before departure time</li>
            <li>This ticket is valid only for the specified date and time</li>
            <li>Present this ticket (printed or digital) at check-in</li>
            <li>Ticket is non-transferable</li>
        </ul>
    </div>

    <div class="footer">
        <p>Thank you for choosing our service!</p>
        <p>For inquiries, please contact our customer service</p>
        <p>This is an electronically generated ticket and does not require a signature</p>
    </div>
</body>
</html>
