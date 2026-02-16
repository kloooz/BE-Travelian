# Travel Booking Platform API Documentation

## Authentication
Base URL: `http://localhost:8000/api`

### 1. Register (USER only)
**POST** `/register`

Create a new customer account.

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password",
    "password_confirmation": "password",
    "phone": "08123456789",
    "address": "Jl. Sudirman No. 1, Jakarta",
    "date_of_birth": "1990-01-01",
    "id_card_number": "1234567890123456"
  }'
```

### 2. Register Admin (Restricted)
**POST** `/admin/register`

Register as a new Admin (Requires Secret Key).

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/admin/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Super Admin",
    "email": "admin@travel.com",
    "password": "password",
    "password_confirmation": "password",
    "admin_secret": "secret_admin_key"
  }'
```

### 3. Login
**POST** `/login`

Login for **USER**, **ADMIN**, and **BOSS** roles.

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password"
  }'
```

### 4. Logout
**POST** `/logout`

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/logout \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

---

## Public Data & Search
No authentication required.

### 1. Search Schedules
**GET** `/search/{originSlug}/{destinationSlug}`

**Query Parameters:**
- `date` (optional): Travel Date (YYYY-MM-DD)
- `passengers` (optional): Number of passengers, default: 1

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/search/jakarta-pusat/bandung-kota?date=2026-02-20&passengers=2" \
  -H "Accept: application/json"
```

### 2. Get Provinces
**GET** `/locations/provinces`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/locations/provinces \
  -H "Accept: application/json"
```

### 3. Get Cities
**GET** `/locations/cities?province_code={code}`

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/cities?province_code=31" \
  -H "Accept: application/json"
```

### 4. Get Districts
**GET** `/locations/districts?city_code={code}`

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/districts?city_code=3171" \
  -H "Accept: application/json"
```

### 5. Get Villages
**GET** `/locations/villages?district_code={code}`

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/villages?district_code=3171010" \
  -H "Accept: application/json"
```

---

## Booking & Payment
Header: `Authorization: Bearer {token}` (Role: USER)

### 1. Create Booking
**POST** `/bookings`

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/bookings \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "schedule_id": 1,
    "num_seats": 2,
    "seats": [4, 5],
    "passengers": [
        { "name": "John Doe", "seatNumber": 4 },
        { "name": "Jane Doe", "seatNumber": 5 }
    ],
    "traveler_name": "John Doe",
    "traveler_email": "john@example.com",
    "traveler_phone": "08123456789",
    "traveler_nik": "1234567890123456"
  }'
```

### 2. List User Bookings
**GET** `/bookings`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/bookings \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 3. Get Booking Details
**GET** `/bookings/{id}`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/bookings/1 \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 4. Process Payment (Mock)
**POST** `/payments/{bookingId}`

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/payments/1 \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 5. Cancel Booking
**POST** `/bookings/{id}/cancel`

Cancel a PENDING booking.

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/bookings/1/cancel \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 6. Request Refund
**POST** `/bookings/{id}/refund`

Request refund for a PAID booking (if ticket not USED).

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/bookings/1/refund \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

---

## Admin / Boss Features
Header: `Authorization: Bearer {token}` (Role: ADMIN, BOSS)

### 1. Dashboard Stats
**GET** `/api/admin/dashboard`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/dashboard \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 2. Validate Check-in
**POST** `/checkin`

Validate ticket by code.

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/checkin \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "booking_code": "BKG-XXXXXX"
  }'
```

### 3. List Transactions
**GET** `/api/admin/transactions`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/transactions \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 4. Admin Management APIs

#### List Services
**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/services \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

#### Create Service
**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/admin/services \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "service_name": "Executive Shuttle",
    "vehicle_type": "SHUTTLE_CAR",
    "route_type": "DYNAMIC",
    "base_price": 50000,
    "price_per_km": 10000,
    "minimum_km": 5,
    "default_seat": 6,
    "description": "Premium shuttle service"
  }'
```

#### Create Route
**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/admin/services/1/routes \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "origin_name": "Jakarta",
    "destination_name": "Bandung",
    "fixed_price": 150000,
    "distance_km": 150
  }'
```

#### Create Schedule
**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/admin/routes/1/schedules \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "departure_time": "2024-03-01 08:00:00",
    "arrival_time": "2024-03-01 11:00:00",
    "available_seat": 40
  }'
```

### 5. Update Booking Status
**POST** `/api/admin/bookings/{id}/status`

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/admin/bookings/1/status \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "status": "USED"
  }'
```

---

## Error Codes
- `401 Unauthorized`: Invalid token or login credentials.
- `403 Forbidden`: User does not have the required role.
- `422 Unprocessable Entity`: Validation error (missing fields, invalid format).
- `404 Not Found`: Resource does not exist.
- `500 Server Error`: Something went wrong on the server.
