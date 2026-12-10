# Inventory Management API

![Tests](https://github.com/hajaj-Murad-M-2001/inventory-ms/actions/workflows/tests.yml/badge.svg)

REST API built with Laravel for managing products and stock, with an auditable history of every stock change.

## Features
- Token authentication (Laravel Sanctum)
- Products CRUD with per-user unique SKU, search and low-stock filter
- Stock movements: `in`, `out` and `adjustment` (stock count)
- Full movement history with `balance_after` for every change
- Authorization with Policies; users only access their own data
- Feature tests with Pest

## Design decisions
- **Quantity is never edited directly.** `quantity` is not mass-assignable; every change goes through `StockService`.
- **Atomic updates.** Each movement runs inside `DB::transaction` with `lockForUpdate()` on the product row, preventing race conditions between concurrent requests.
- **No negative stock.** Insufficient stock returns `422`, and nothing is written (no product update, no movement).
- **Audit trail.** `stock_movements` stores a signed quantity and the resulting balance.

## Tech Stack
Laravel 13, PHP 8.4+, MySQL, Sanctum, Pest

## Installation
```bash
git clone https://github.com/hajaj-Murad-M-2001/inventory-ms.git
cd inventory-ms
composer install
cp .env.example .env
php artisan key:generate
# configure MySQL in .env
php artisan migrate
php artisan serve
```

## API Endpoints
| Method | Endpoint | Description |
|---|---|---|
| POST | /api/register | Register |
| POST | /api/login | Login |
| POST | /api/logout | Logout |
| GET | /api/products | List (`?search=`, `?low_stock=1`) |
| POST | /api/products | Create |
| GET/PATCH/DELETE | /api/products/{id} | Show / Update / Delete |
| GET | /api/products/{id}/movements | Movement history |
| POST | /api/products/{id}/movements | Add movement (`type`, `quantity`, `reason`) |

All requests need `Accept: application/json`; protected routes need `Authorization: Bearer <token>`.

## Testing
```bash
php artisan test
```