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
            background-color: #e74c3c;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .content {
            padding: 20px;
            background-color: #f9f9f9;
        }
        .expired-badge {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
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
            border-left: 4px solid #e74c3c;
        }
        .detail-row {
            margin: 10px 0;
        }
        .label {
            font-weight: bold;
            color: #555;
        }
        .info-box {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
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
            <h1>Booking Expired</h1>
        </div>
        
        <div class="content">
            <p>Dear {{ $booking->user->name }},</p>
            
            <div class="expired-badge">
                Your booking has been cancelled due to payment timeout
            </div>
            
            <p>Unfortunately, we did not receive your payment within the 15-minute time limit. Your booking has been automatically cancelled and the reserved seats have been released.</p>
            
            <div class="booking-details">
                <h3>Cancelled Booking Details</h3>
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
                    <span class="label">Expired At:</span> {{ $booking->expired_at->format('d M Y H:i') }}
                </div>
            </div>
            
            <div class="info-box">
                <strong>Want to book again?</strong><br>
                You can create a new booking for the same or different schedule. Please make sure to complete the payment within 15 minutes to secure your reservation.
            </div>
            
            <p>We apologize for any inconvenience. If you have any questions, please don't hesitate to contact our customer service.</p>
            
            <p>Thank you for your understanding.</p>
        </div>
        
        <div class="footer">
            <p>This is an automated email. Please do not reply to this message.</p>
            <p>&copy; {{ date('Y') }} Travel Booking Platform. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
