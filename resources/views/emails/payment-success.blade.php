<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        .logo-icon {
            width: 35px;
            height: 35px;
            background: white;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            color: #1e3a8a;
        }
        .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: white;
        }
        .content {
            padding: 20px;
            background-color: #f9f9f9;
        }
        .success-badge {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
        }
        .booking-details {
            background-color: white;
            padding: 15px;
            margin: 20px 0;
            border-left: 4px solid #27ae60;
        }
        .detail-row {
            margin: 10px 0;
        }
        .label {
            font-weight: bold;
            color: #555;
        }
        .ticket-info {
            background-color: #e8f5e9;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            text-align: center;
        }
        .ticket-code {
            font-size: 24px;
            font-weight: bold;
            color: #27ae60;
            margin: 10px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <div class="logo-icon">T</div>
                <div class="logo-text">Travelian</div>
            </div>
            <h1>✓ Payment Successful!</h1>
        </div>
        
        <div class="content">
            <p>Dear {{ $booking->user->name }},</p>
            
            <div class="success-badge">
                Your payment has been confirmed!
            </div>
            
            <p>Thank you for your payment. Your booking is now confirmed and your e-ticket has been generated.</p>
            
            <div class="ticket-info">
                <p><strong>Your Ticket Code:</strong></p>
                <div class="ticket-code">{{ $ticket->ticket_code }}</div>
                <p><small>Please save this code for check-in</small></p>
            </div>
            
            <div class="booking-details">
                <h3>Booking Details</h3>
                <div class="detail-row">
                    <span class="label">Booking Code:</span> {{ $booking->booking_code }}
                </div>
                <div class="detail-row">
                    <span class="label">Service:</span> {{ $booking->schedule->route->service->service_name }}
                </div>
                <div class="detail-row">
                    <span class="label">Vehicle Type:</span> 
                    @if($booking->schedule->route->service->vehicle_type === 'SHUTTLE_CAR')
                        Shuttle Car
                    @elseif($booking->schedule->route->service->vehicle_type === 'MINIBUS')
                        Minibus
                    @elseif($booking->schedule->route->service->vehicle_type === 'BUS')
                        Bus
                    @else
                        {{ $booking->schedule->route->service->vehicle_type }}
                    @endif
                </div>
                <div class="detail-row">
                    <span class="label">Route:</span> {{ $booking->schedule->route->origin_name }} → {{ $booking->schedule->route->destination_name }}
                </div>
                <div class="detail-row">
                    <span class="label">Departure:</span> {{ $booking->schedule->departure_time->format('d M Y H:i') }}
                </div>
                <div class="detail-row">
                    <span class="label">Arrival:</span> {{ $booking->schedule->arrival_time->format('d M Y H:i') }}
                </div>
                <div class="detail-row">
                    <span class="label">Number of Seats:</span> {{ $booking->num_seats }}
                </div>
                <div class="detail-row">
                    <span class="label">Total Paid:</span> <strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                </div>
            </div>
            
            <p><strong>Your e-ticket is attached to this email:</strong></p>
            <ul>
                <li>PDF Ticket - Print or show on your mobile device</li>
                <li>QR Code - For quick check-in</li>
            </ul>
            
            <p><strong>Important Reminders:</strong></p>
            <ul>
                <li>Please arrive at least 30 minutes before departure</li>
                <li>Bring a valid ID card</li>
                <li>Present your e-ticket (printed or digital) at check-in</li>
            </ul>
            
            <p>Have a safe and pleasant journey!</p>
        </div>
        
        <div class="footer">
            <p>This is an automated email. Please do not reply to this message.</p>
            <p>&copy; {{ date('Y') }} Travel Booking Platform. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
