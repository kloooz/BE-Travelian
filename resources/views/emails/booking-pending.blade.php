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
        .booking-details {
            background-color: white;
            padding: 15px;
            margin: 20px 0;
            border-left: 4px solid #3498db;
        }
        .detail-row {
            margin: 10px 0;
        }
        .label {
            font-weight: bold;
            color: #555;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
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
            <h1>Booking Pending</h1>
        </div>
        
        <div class="content">
            <p>Dear {{ $booking->user->name }},</p>
            
            <p>Your booking has been created successfully! Please complete your payment within <strong>15 minutes</strong> to confirm your reservation.</p>
            
            <div class="booking-details">
                <h3>Booking Details</h3>
                <div class="detail-row">
                    <span class="label">Booking Code:</span> {{ $booking->booking_code }}
                </div>
                <div class="detail-row">
                    <span class="label">Service:</span> {{ $booking->schedule->route->service->service_name }}
                </div>
                <div class="detail-row">
                    <span class="label">Route:</span> {{ $booking->schedule->route->origin_name }} → {{ $booking->schedule->route->destination_name }}
                </div>
                <div class="detail-row">
                    <span class="label">Departure:</span> {{ $booking->schedule->departure_time->format('d M Y H:i') }}
                </div>
                <div class="detail-row">
                    <span class="label">Number of Seats:</span> {{ $booking->num_seats }}
                </div>
                <div class="detail-row">
                    <span class="label">Total Price:</span> <strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                </div>
            </div>
            
            <div class="warning">
                <strong>⏰ Payment Deadline:</strong><br>
                {{ $booking->expired_at->format('d M Y H:i') }}<br>
                <small>Your booking will be automatically cancelled if payment is not completed before this time.</small>
            </div>
            
            <p>To complete your payment, please use the following booking code:</p>
            <p style="text-align: center; font-size: 24px; font-weight: bold; color: #2c3e50;">{{ $booking->booking_code }}</p>
            
            <p>Thank you for choosing our service!</p>
        </div>
        
        <div class="footer">
            <p>This is an automated email. Please do not reply to this message.</p>
            <p>&copy; {{ date('Y') }} Travel Booking Platform. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
