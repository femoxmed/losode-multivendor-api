# Losode Vendor Inventory API

Laravel API and React admin dashboard for a multi-vendor product and inventory
management system.

## Highlights

- Vendor registration, login, logout, and token authentication with Laravel
  Sanctum
- Role-based access for admin and vendor users
- Vendor product CRUD with stock adjustment controls
- Public active product listing, product detail, and search
- Atomic order placement with stock locking and idempotency support
- Email notifications for new orders, customer confirmations, and low stock
  alerts
- Redis-ready cache and queue configuration
- Swagger UI at `/docs`
- React admin dashboard for overview, users, products, and orders
- Docker setup for API, queue worker, MySQL, Redis, Mailpit, and frontend

## Stack

- PHP 8.3
- Laravel 11
- Laravel Sanctum
- MySQL 8
- Redis 7
- Mailpit
- React 18 with Vite
- Docker Compose

## Default Seeded Accounts

### Admin

- Email: `admin@losode.test`
- Password: `Password123`

### Vendors

- Email: `vendor1@example.com`
- Password: `password`
- Email: `vendor2@example.com`
- Password: `password`

## Features

### Authentication

- `POST /api/register` creates a vendor account
- `POST /api/login` authenticates admin or vendor users
- `POST /api/logout` invalidates the current access token
- `GET /api/me` returns the authenticated user

### Vendor Product Management

Authenticated vendors can:

- create products
- update owned products
- delete owned products
- list owned products
- adjust stock using `set`, `increment`, and `decrement`

### Public Product Access

Guests can:

- list active products
- search products by name
- view a single active product

### Inventory Handling

- stock cannot go below zero
- order flow uses transactions and `lockForUpdate()`
- concurrent purchase attempts are serialized safely
- vendor stock updates support controlled adjustments

### Idempotent Orders

`POST /api/orders` requires an `Idempotency-Key` header.

Behavior:

- same key + same payload returns the original order response
- same key + different payload returns conflict
- duplicate stock reduction is prevented

### Admin Functions

Authenticated admins can:

- view dashboard metrics
- list users
- list products
- update or delete products
- list orders
- update order status

### Mail Notifications

After a successful order commit:

- vendor receives a new order email
- customer receives an order confirmation when an email is supplied
- vendor receives a low stock email when the threshold is reached

## API Route Summary

### Public

- `POST /api/register`
- `POST /api/login`
- `GET /api/products`
- `GET /api/products/{idOrSlug}`
- `POST /api/orders`

### Authenticated

- `GET /api/me`
- `POST /api/logout`

### Vendor

- `GET /api/vendor/products`
- `POST /api/vendor/products`
- `GET /api/vendor/products/{idOrSlug}`
- `PUT /api/vendor/products/{product}`
- `PATCH /api/vendor/products/{product}`
- `DELETE /api/vendor/products/{product}`

### Admin

- `GET /api/admin/dashboard`
- `GET /api/admin/users`
- `GET /api/admin/products`
- `PATCH /api/admin/products/{product}`
- `DELETE /api/admin/products/{product}`
- `GET /api/admin/orders`
- `PATCH /api/admin/orders/{order}/status`

## Swagger

- UI: `http://localhost:8000/docs`
- Raw spec: `http://localhost:8000/openapi.json`

Use `POST /api/login` to get a token, then click **Authorize** in Swagger and
paste `Bearer <token>`.

## Frontend

React admin dashboard location:

- `frontend/admin-dashboard`

Default local URL:

- `http://localhost:5173`

The frontend calls the API at `http://localhost:8000/api`.

## Mail Testing

Mailpit UI:

- `http://localhost:8025`

SMTP host used by Laravel in Docker:

- host: `mailpit`
- port: `1025`

## Local Setup Without Docker

### Backend

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Queue worker

```bash
php artisan queue:work
```

### Frontend

```bash
cd frontend/admin-dashboard
npm install
npm run dev
```

## Docker Setup

### Start all services

```bash
docker-compose down --remove-orphans
docker-compose up -d --build
```

### Install backend dependencies and prepare the app

```bash
docker-compose exec app composer install
docker-compose exec app cp .env.example .env
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed
```

### Useful URLs

- API: `http://localhost:8000`
- Swagger: `http://localhost:8000/docs`
- React admin dashboard: `http://localhost:5173`
- Mailpit: `http://localhost:8025`
- MySQL from host: `127.0.0.1:3307`
- Redis from host: `127.0.0.1:6379`

## Environment Notes

Default Docker-oriented values in `.env.example`:

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=losode_inventory
DB_USERNAME=root
DB_PASSWORD=secret

CACHE_STORE=redis
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=file

REDIS_HOST=redis
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

## Testing Mail Flow

1. Start the stack
2. Log in as admin or vendor
3. Place an order through Swagger or another API client
4. Open Mailpit at `http://localhost:8025`
5. Review the vendor and customer notifications

## Order Example

```http
POST /api/orders
Idempotency-Key: 6cb3432a-8c83-4d70-bd1a-9cb0fe5c2f9a
Content-Type: application/json

{
  "product_id": 1,
  "quantity": 2,
  "customer_name": "Guest Buyer",
  "customer_email": "buyer@example.com"
}
```

## Design Notes

- products, orders, and idempotency records are stored in normalized relational
  tables
- order placement uses transactions to keep stock and order creation consistent
- Redis is used for cache and queue workloads
- Mailpit provides a local mailbox for development and testing
- the admin dashboard is intentionally separated from the backend so the API can
  be consumed independently
