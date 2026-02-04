# Travelian API

## Overview
Travelian is a comprehensive backend API for a travel booking platform. It manages users, services, routes, schedules, bookings, and payments. It includes a robust location system covering all of Indonesia (Provinces, Cities, Districts, Villages).

## Setup & Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL

### Installation Steps
1. **Clone the repository**
   ```bash
   git clone <repository_url>
   cd travel-booking-api
   ```

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Environment Setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Configure your database credentials in `.env`.*

4. **Run Migrations & Seeders**
   This will set up the database, including the massive Indonesia location data and Travelian specific routes.
   ```bash
   php artisan migrate
   php artisan laravolt:indonesia:seed
   php artisan db:seed
   ```
   *Note: `db:seed` includes `TravelianRouteSeeder` which populates the Bandung-Jakarta shuttle routes.*

5. **Serve the Application**
   ```bash
   php artisan serve
   ```

## Location Data
The system uses the `laravolt/indonesia` package to provide complete location data:
- **Provinces**: 34+ records
- **Cities**: 500+ records
- **Districts**: 7000+ records
- **Villages**: 83000+ records

## API Documentation

### Base URL
`http://localhost:8000/api`

### 1. Public Location Routes
These endpoints are public and do not require authentication.

#### Get Provinces
**GET** `/locations/provinces`
Returns list of all provinces.

#### Get Cities
**GET** `/locations/cities?province_code={code}`
Returns cities for a specific province.
- `province_code` (required): Code of the province (e.g., `31` for DKI Jakarta).

#### Get Districts
**GET** `/locations/districts?city_code={code}`
Returns districts for a specific city.
- `city_code` (required): Code of the city.

#### Get Villages
**GET** `/locations/villages?district_code={code}`
Returns villages for a specific district.
- `district_code` (required): Code of the district.

---

### 2. Authentication

#### Register (User)
**POST** `/register`
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password",
    "password_confirmation": "password",
    "phone": "08123456789",
    "address": "Jakarta"
}
```

#### Login
**POST** `/login`
```json
{
    "email": "john@example.com",
    "password": "password"
}
```

#### Logout
**POST** `/logout`
Headers: `Authorization: Bearer {token}`

---

### 3. User Routes (Requires Auth)

#### List Bookings
**GET** `/bookings`

#### Create Booking
**POST** `/bookings`
```json
{
    "schedule_id": 1,
    "num_seats": 2
}
```

---

### 4. Admin Routes (Requires Admin/Boss Role)

#### Dashboard Stats
**GET** `/admin/dashboard`

#### Manage Services
**GET** `/admin/services`
**POST** `/admin/services`

#### Manage Routes
**GET** `/admin/services/{serviceId}/routes`
**POST** `/admin/services/{serviceId}/routes`

#### Manage Schedules
**GET** `/admin/routes/{routeId}/schedules`
**POST** `/admin/routes/{routeId}/schedules`

---

## Seeded Data (Travelian)
The seeders automatically create a **Travelian SHUTTLE** service with the following fixed routes (prices included):
- **From Buah Batu**: Grogol, Kelapa Gading, Rasuna Said, Rawamangun, Rawasari, Slipi, Melawai, Tebet.
- **From Cimareme**: Sarinah, Tebet, Rasuna Said.
- **From Moh Toha**: Melawai.
- **From Pasteur 2**: Cinere 2, Indomaret Plus Fatmawati, Lenteng Agung 1, Melawai, Tebet.
- **From Surapati 2**: Slipi, Sarinah, Melawai, Tebet.
- **From Soreang & Kopo**: Melawai, Tebet.
- **From Cimahi**: Sarinah, Tebet.

*Prices range from Rp 64,999 to Rp 113,000.*
