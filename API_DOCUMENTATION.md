# Travel Booking Platform API Documentation

## Authentication
Base URL: `http://localhost:8000/api`

### 1. Register (USER only)
**POST** `/register`

Create a new customer account.

**Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password",
    "password_confirmation": "password",
    "phone": "08123456789",
    "address": "Jl. Sudirman No. 1, Jakarta",
    "date_of_birth": "1990-01-01",
    "id_card_number": "1234567890123456"
}
```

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

**Body:**
```json
{
    "name": "Super Admin",
    "email": "admin@travel.com",
    "password": "password",
    "password_confirmation": "password",
    "admin_secret": "secret_admin_key"
}
```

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

**Body:**
```json
{
    "email": "john@example.com",
    "password": "password"
}
```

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

**Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": { ... },
        "token": "1|laravel_sanctum_token...",
        "token_type": "Bearer"
    }
}
```

### 4. Logout
**POST** `/logout`
Header: `Authorization: Bearer {token}`

Revoke current access token.

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/logout \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

---

## Location Endpoints (Public)
No authentication required.

### 1. Get Provinces
**GET** `/locations/provinces`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/locations/provinces \
  -H "Accept: application/json"
```

### 2. Get Cities
**GET** `/locations/cities`

**Query Parameters:**
- `province_code` (required)

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/cities?province_code=31" \
  -H "Accept: application/json"
```

### 3. Get Districts
**GET** `/locations/districts`

**Query Parameters:**
- `city_code` (required)

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/districts?city_code=3171" \
  -H "Accept: application/json"
```

### 4. Get Villages
**GET** `/locations/villages`

**Query Parameters:**
- `district_code` (required)

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/locations/villages?district_code=3171010" \
  -H "Accept: application/json"
```

---

## User Endpoints
Header: `Authorization: Bearer {token}` (Role: USER)

### 1. Create Booking
**POST** `/bookings`

**Body:**
```json
{
    "schedule_id": 1,
    "num_seats": 2,
    "origin_lat": -6.123456, // Optional, for DYNAMIC route pricing
    "origin_lng": 106.123456, // Optional
    "destination_lat": -6.987654, // Optional
    "destination_lng": 107.987654 // Optional
}
```

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/bookings \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "schedule_id": 1,
    "num_seats": 2
  }'
```

### 2. List Bookings
**GET** `/bookings`

Get all bookings for the logged-in user.

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/bookings \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 3. Get Booking Details
**GET** `/bookings/{id}`

Get detailed info including transaction and ticket status.

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/bookings/1 \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 4. Process Payment (Mock)
**POST** `/payments/{bookingId}`

Complete payment for a pending booking. Generates e-ticket.

***Note:** Must be called within 15 minutes of booking creation.*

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

## Admin / Boss Endpoints
Header: `Authorization: Bearer {token}` (Role: ADMIN, BOSS)

### 1. Dashboard Stats
**GET** `/api/admin/dashboard`
Returns total revenue, booking counts, user counts.

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/dashboard \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 2. List Services
**GET** `/api/admin/services`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/services \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 3. Create Service
**POST** `/api/admin/services`

**Body:**
```json
{
    "service_name": "Executive Shuttle",
    "vehicle_type": "SHUTTLE_CAR", // TRAIN, FLIGHT, SHUTTLE_CAR, BUS
    "route_type": "DYNAMIC", // FIXED, DYNAMIC
    "base_price": 50000,
    "price_per_km": 10000, // Required for DYNAMIC
    "minimum_km": 5, // Required for DYNAMIC
    "default_seat": 6,
    "description": "Premium shuttle service"
}
```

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

### 4. Create Route
**POST** `/api/admin/services/{serviceId}/routes`

**Body (Fixed Route):**
```json
{
    "origin_name": "Jakarta",
    "destination_name": "Bandung",
    "fixed_price": 150000,
    "distance_km": 150
}
```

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

### 5. Create Schedule
**POST** `/api/admin/routes/{routeId}/schedules`

**Body:**
```json
{
    "departure_time": "2024-03-01 08:00:00",
    "arrival_time": "2024-03-01 11:00:00",
    "available_seat": 40
}
```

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

### 6. List Bookings (Admin View)
**GET** `/api/admin/bookings?status=PAID`
Filter by status, search by booking code.

**cURL Example:**
```bash
curl -X GET "http://localhost:8000/api/admin/bookings?status=PAID" \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

### 7. List Transactions (Admin View)
**GET** `/api/admin/transactions`

**cURL Example:**
```bash
curl -X GET http://localhost:8000/api/admin/transactions \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Accept: application/json"
```

---

## Shared / Public Endpoints

### 1. Check-in (Ticket Validation)
**POST** `/checkin`
Header: `Authorization: Bearer {token}`

Validate a ticket using its code.

**Body:**
```json
{
    "ticket_code": "TKT-ABC123XYZ"
}
```

**cURL Example:**
```bash
curl -X POST http://localhost:8000/api/checkin \
  -H "Authorization: Bearer {YOUR_TOKEN_HERE}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "ticket_code": "TKT-ABC123XYZ"
  }'
```

---

## Error Codes
- `401 Unauthorized`: Invalid token or login credentials.
- `403 Forbidden`: User does not have the required role.
- `422 Unprocessable Entity`: Validation error (missing fields, invalid format).
- `404 Not Found`: Resource does not exist.
- `500 Server Error`: Something went wrong on the server.
