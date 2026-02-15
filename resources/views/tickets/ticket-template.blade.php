<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>E-Ticket - {{ $ticket->ticket_code }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #333;
            padding: 0;
            margin: 0;
        }
        .header {
            background-color: #1e3a8a;
            color: white;
            text-align: center;
            padding: 25px 20px;
        }
        .header-logo {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        .header-subtitle {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-top: 10px;
        }
        .header-tagline {
            font-size: 10px;
            opacity: 0.8;
            margin-top: 5px;
        }
        .container {
            padding: 20px 30px;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #1e3a8a;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 5px;
            margin-bottom: 12px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 6px 0;
            vertical-align: top;
        }
        .info-label {
            width: 140px;
            font-weight: bold;
            color: #666;
        }
        .info-value {
            color: #333;
        }
        .ticket-code-box {
            background-color: #f0f7ff;
            border: 2px solid #1e3a8a;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            margin: 20px 0;
        }
        .ticket-code-label {
            font-size: 11px;
            color: #666;
            margin-bottom: 5px;
        }
        .ticket-code-value {
            font-size: 22px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 2px;
        }
        .qr-section {
            text-align: center;
            margin: 25px 0;
            padding: 20px;
            background-color: #fafafa;
            border: 1px solid #eee;
        }
        .qr-section img {
            width: 150px;
            height: 150px;
        }
        .qr-section p {
            margin-top: 10px;
            font-size: 11px;
            color: #666;
        }
        .important-box {
            background-color: #fff8e1;
            border-left: 4px solid #ffc107;
            padding: 12px 15px;
            margin: 20px 0;
        }
        .important-box strong {
            color: #856404;
        }
        .important-box ul {
            margin: 8px 0 0 20px;
            color: #856404;
        }
        .important-box li {
            margin: 4px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #eee;
            margin-top: 20px;
        }
        .status-badge {
            display: inline-block;
            background-color: #22c55e;
            color: white;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .route-display {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            text-align: center;
            padding: 15px;
            background-color: #f8fafc;
            border-radius: 8px;
            margin: 15px 0;
        }
        .route-arrow {
            color: #3b82f6;
            margin: 0 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">Travelian</div>
        <div class="header-subtitle">E-TICKET</div>
        <div class="header-tagline">Your Journey, Our Priority</div>
    </div>

    <div class="container">
        <!-- Ticket Code Box -->
        <div class="ticket-code-box">
            <div class="ticket-code-label">KODE TIKET</div>
            <div class="ticket-code-value">{{ $ticket->ticket_code }}</div>
        </div>

        <!-- Ticket Info -->
        <div class="section">
            <div class="section-title">Informasi Tiket</div>
            <table class="info-table">
                <tr>
                    <td class="info-label">Kode Booking</td>
                    <td class="info-value">{{ $booking->booking_code }}</td>
                </tr>
                <tr>
                    <td class="info-label">Tanggal Terbit</td>
                    <td class="info-value">{{ $booking->transaction->paid_at ? $booking->transaction->paid_at->format('d M Y, H:i') : now()->format('d M Y, H:i') }}</td>
                </tr>
                <tr>
                    <td class="info-label">Status</td>
                    <td class="info-value"><span class="status-badge">{{ $booking->status }}</span></td>
                </tr>
            </table>
        </div>

        <!-- Route Display -->
        <div class="route-display">
            {{ $booking->schedule->route->origin_name }} 
            <span class="route-arrow">ke</span> 
            {{ $booking->schedule->route->destination_name }}
        </div>

        <!-- Booker Info -->
        <div class="section">
            <div class="section-title">Informasi Pemesan</div>
            <table class="info-table">
                <tr>
                    <td class="info-label">Nama</td>
                    <td class="info-value">{{ $booking->traveler_name ?? $booking->user->name }}</td>
                </tr>
                <tr>
                    <td class="info-label">Email</td>
                    <td class="info-value">{{ $booking->user->email }}</td>
                </tr>
                @if($booking->traveler_phone)
                <tr>
                    <td class="info-label">No. Telepon</td>
                    <td class="info-value">{{ $booking->traveler_phone }}</td>
                </tr>
                @endif
                @if($booking->traveler_nik)
                <tr>
                    <td class="info-label">NIK</td>
                    <td class="info-value">{{ $booking->traveler_nik }}</td>
                </tr>
                @endif
            </table>
        </div>

        <!-- Passenger List -->
        @if($booking->passengers && is_array($booking->passengers) && count($booking->passengers) > 0)
        <div class="section">
            <div class="section-title">Daftar Penumpang</div>
            <table class="info-table">
                <tr>
                    <td class="info-label" style="width: 30px;">No</td>
                    <td class="info-label">Nama Penumpang</td>
                    <td class="info-label">No. Kursi</td>
                </tr>
                @foreach($booking->passengers as $index => $passenger)
                <tr>
                    <td class="info-value">{{ $index + 1 }}</td>
                    <td class="info-value">{{ $passenger['name'] ?? '-' }}</td>
                    <td class="info-value">Kursi {{ $passenger['seatNumber'] ?? '-' }}</td>
                </tr>
                @endforeach
            </table>
        </div>
        @endif

        <!-- Travel Details -->
        <div class="section">
            <div class="section-title">Detail Perjalanan</div>
            <table class="info-table">
                <tr>
                    <td class="info-label">Layanan</td>
                    <td class="info-value">{{ $booking->schedule->route->service->service_name }}</td>
                </tr>
                <tr>
                    <td class="info-label">Tipe Kendaraan</td>
                    <td class="info-value">
                        @if($booking->schedule->route->service->vehicle_type === 'SHUTTLE_CAR')
                            Shuttle Car
                        @elseif($booking->schedule->route->service->vehicle_type === 'MINIBUS')
                            Minibus
                        @elseif($booking->schedule->route->service->vehicle_type === 'BUS')
                            Bus
                        @else
                            {{ $booking->schedule->route->service->vehicle_type }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="info-label">Keberangkatan</td>
                    <td class="info-value">{{ $booking->schedule->departure_time->format('d M Y, H:i') }}</td>
                </tr>
                <tr>
                    <td class="info-label">Tiba</td>
                    <td class="info-value">{{ $booking->schedule->arrival_time->format('d M Y, H:i') }}</td>
                </tr>
                <tr>
                    <td class="info-label">Jumlah Kursi</td>
                    <td class="info-value">{{ $booking->num_seats }} orang</td>
                </tr>
                <tr>
                    <td class="info-label">Total Harga</td>
                    <td class="info-value"><strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong></td>
                </tr>
            </table>
        </div>

        <!-- QR Code - Page 2 -->
        <div class="qr-section" style="page-break-before: always; margin-top: 50px;">
            <p><strong>Scan QR Code untuk Check-in</strong></p>
            <div style="margin: 20px auto; text-align: center;">
                <img src="{{ $qrCode }}" alt="QR Code" style="width: 200px; height: 200px;" />
            </div>
            <p>Tunjukkan QR code ini kepada petugas saat check-in</p>
        </div>

        <!-- Important Notes -->
        <div class="important-box">
            <strong>PENTING:</strong>
            <ul>
                <li>Hadir minimal 30 menit sebelum keberangkatan</li>
                <li>Bawa identitas diri yang valid (KTP/SIM)</li>
                <li>Tunjukkan e-ticket ini (cetak atau digital) saat check-in</li>
            </ul>
        </div>
    </div>

    <div class="footer">
        <p>Terima kasih telah memilih Travelian. Selamat menikmati perjalanan!</p>
        <p>&copy; {{ date('Y') }} Travelian. All rights reserved.</p>
    </div>
</body>
</html>
