# Mini Order API

REST API для управління замовленнями в невеликому e-commerce сервісі.

## Tech Stack

- PHP 8.4
- Laravel
- MySQL 8.0
- Nginx
- Docker / Docker Compose

## Features

- Створення замовлення
- Перегляд замовлення
- Зміна статусу замовлення
- Перевірка залишків товару на складі
- Автоматичний розрахунок total amount
- Збереження ціни товару на момент замовлення
- Транзакції при створенні замовлення
- Eager loading для уникнення N+1
- Form Request validation
- Service layer
- Repository pattern
- Feature tests

## Installation

```bash
git clone <repository-url>
cd mini-order-api
```
```bash
docker compose up -d --build
```
```bash
docker compose exec app composer install
```
```bash
docker compose exec app cp .env.example .env
```

## Налаштувати .env

```env
APP_URL=http://localhost:8080

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=mini_order_api
DB_USERNAME=laravel
DB_PASSWORD=password

SESSION_DRIVER=file
```
```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

## Application URL

```url
http://localhost:8080
```

## API Endpoints

### Create order

```http request
POST /api/orders
```

Request

```json
{
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    },
    {
      "product_id": 3,
      "quantity": 1
    }
  ]
}
```

Example

```bash
curl -X POST http://localhost:8080/api/orders \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "items": [
      { "product_id": 1, "quantity": 2 },
      { "product_id": 3, "quantity": 1 }
    ]
  }'
```

Response

```json
{
  "data": {
    "id": 1,
    "status": "pending",
    "total_amount": "220.00",
    "items": [
      {
        "product_id": 1,
        "name": "Product A",
        "quantity": 2,
        "price_at_order": "50.00"
      },
      {
        "product_id": 3,
        "name": "Product C",
        "quantity": 1,
        "price_at_order": "120.00"
      }
    ],
    "created_at": "2026-04-24T10:15:15.000000Z"
  }
}
```

### Get order

```http request
GET /api/orders/{id}
```

Example

```bash
curl -X GET http://localhost:8080/api/orders/1 \
  -H "Accept: application/json"
```

### Update order status

```http request
PATCH /api/orders/{id}/status
```

Allowed status transitions

- pending    -> processing
- processing -> completed
- pending    -> cancelled

Request

```json
{
  "status": "processing"
}
```

Example

```bash
curl -X PATCH http://localhost:8080/api/orders/1/status \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "status": "processing"
  }'
```

## Validation and Business Errors

If product stock is not enough, API returns 422:

```json
{
  "message": "Not enough stock for product Product A. Available: 1, requested: 3.",
  "errors": {
    "items": [
      "Not enough stock for product Product A. Available: 1, requested: 3."
    ]
  }
}
```

Invalid status transition also returns 422.

## Running Tests

Create test database:

```bash
docker compose exec mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS mini_order_api_test;"
```

Grant permissions:

```bash
docker compose exec mysql mysql -uroot -proot -e "GRANT ALL PRIVILEGES ON mini_order_api_test.* TO 'laravel'@'%'; FLUSH PRIVILEGES;"
```

Run tests:

```bash
docker compose exec app php artisan test
```

Run only order creation tests:

```bash
docker compose exec app php artisan test --filter=CreateOrderTest
```

## Project Structure

```plain text
app/
├── Http/
│   ├── Controllers/Api/OrderController.php
│   ├── Requests/StoreOrderRequest.php
│   ├── Requests/UpdateOrderStatusRequest.php
│   └── Resources/OrderResource.php
├── Models/
│   ├── Product.php
│   ├── Order.php
│   └── OrderItem.php
├── Repositories/OrderRepository.php
└── Services/OrderService.php
```

## Notes

Business logic is placed in OrderService.

Controllers are responsible only for HTTP request handling and returning responses.

Database queries related to orders are placed in OrderRepository.

Order creation is wrapped in a database transaction.

Products are loaded with lockForUpdate() during order creation to avoid race conditions with stock updates.
