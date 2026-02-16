# Travelian - Backend API

This is the backend API for Travelian, built with Laravel.

## Prerequisites

- PHP >= 8.2
- Composer
- MySQL Database

## Installation

1. Navigate to the project directory:
   ```bash
   cd travel-booking-api
   ```

2. Install PHP dependencies:
   ```bash
   composer install
   ```

3. Setup environment variables:
   ```bash
   cp .env.example .env
   ```
   Update the `.env` file with your database credentials.

4. Generate application key:
   ```bash
   php artisan key:generate
   ```

5. Run database migrations and seeders:
   ```bash
   php artisan migrate:fresh --seed
   ```

## Running the Application

To start the local development server:

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`.

## API Documentation

The API documentation is generated using Swagger/OpenAPI. You can access it at:
`http://localhost:8000/api/documentation`

To regenerate the documentation:

```bash
php artisan l5-swagger:generate
```

## Storage Link

Ensure the storage link is created for file uploads:

```bash
php artisan storage:link
```
