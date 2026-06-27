# Order & Payment Management System REST API

A professional, enterprise-grade Laravel REST API demonstrating Layered Architecture, SOLID principles, strict type-safety, and design patterns.

---

## 🏗️ Architectural Overview

This system follows a strict **Layered Architecture** to segregate concerns and decouple business rules from infrastructure implementations:

```
Http Layer        → Controllers, Form Requests, Resources, Middleware
                    (Handles HTTP inputs and JSON serialization ONLY)

Application Layer → Services (OrderService, PaymentService)
                    (Orchestrates business use cases, transactional boundaries)

Domain Layer      → Models, Enums, DTOs, Contracts, Policies, Exceptions
                    (Core business logic, state enums, exception shapes)

Infrastructure    → Repositories, Gateways, PaymentGatewayFactory
                    (DB access implementations, third-party network drivers)
```

### Key Design Patterns Used
- **Strategy Pattern**: Extensible payment gateways via `PaymentGatewayInterface` (Stripe, PayPal, Mock).
- **Factory Pattern**: `PaymentGatewayFactory` instantiates the correct gateway driver dynamically at runtime based on configs.
- **Repository Pattern**: `EloquentOrderRepository` and `EloquentPaymentRepository` encapsulate database query logic, facilitating easy testing.
- **Data Transfer Objects (DTOs)**: Requests are mapped to immutable `CreateOrderDTO`, `UpdateOrderDTO`, and `PaymentDTO` structures before hitting services.
- **Value Objects**: `PaymentResult` is a final, immutable object representing charge/refund results.

---

## 🗂️ Database Schema

All database fields enforce structural safety, indexing, and strict CHECK validations:
- **`users`**: Manages credentials and JWT subjects.
- **`orders`**: Holds orders data with soft delete safety. Column `status` is backed by `OrderStatus` enum integers. DB level constraint enforces `total_amount > 0`.
- **`order_items`**: Manages line items. Cascade deletes with parent order. DB level constraints enforce positive quantity, unit price, and subtotals.
- **`payments`**: Restricts deletion on parent order (financial audit ledger protection). Employs unique `idempotency_key` and unique `gateway_transaction_id`.

---

## 📋 Core Business Rules

| Rule ID | Rule Details |
|---------|--------------|
| **BR-01** | Payments are only allowed on orders in the `confirmed` status. |
| **BR-02** | An order cannot be deleted (even softly) if it has any associated payments. |
| **BR-03** | Order total amounts and line item prices/quantities must always be positive. |
| **BR-04** | Users are strictly sandboxed: they can only view, create, modify, or pay their own orders (enforced via explicit Policies). |
| **BR-05** | A payment amount cannot exceed the order's remaining balance. |
| **BR-06** | A fully paid order cannot be charged again. |
| **BR-07** | Only gateway drivers enabled in `config/payment.php` may be resolved at runtime. |

---

## ⚙️ Requirements & Installation

### Requirements
- PHP 8.2+
- MySQL 8.0+
- Composer

### Installation Steps

1. **Clone the Repository**
   ```bash
   git clone <repo-url> tocaan-task
   cd tocaan-task
   ```

2. **Install Composer Dependencies**
   ```bash
   composer install
   ```

3. **Configure Environment Variables**
   Create a local environment file:
   ```bash
   cp .env.example .env
   ```
   *Modify the `DB_*` database variables in `.env` to match your local database connection.*

4. **Generate Application Keys**
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```

5. **Run Migrations & Seed Database**
   Creates all tables, schema constraints, and seeds dummy records:
   ```bash
   php artisan migrate:fresh --seed
   ```
   *This seeds a default test user:*
   - **Email:** `test@example.com`
   - **Password:** `password`

6. **Start Development Server**
   ```bash
   php artisan serve
   ```
   The local URL defaults to: `http://localhost:8000/api/v1`

---

## 🧪 Testing

The API features a comprehensive test suite (Unit and Feature tests) covering 100% of business rules, state rules, exception structures, and endpoints:

Run the test suite using PHPUnit:
```bash
php artisan test
```

---

## 🌐 API Reference

All requests must be prefixed with `/api/v1`. Authentication header `Authorization: Bearer {token}` is required on protected routes.

### Auth Endpoints
- `POST /auth/register` (Public) - Register a new user. Returns user object and JWT.
- `POST /auth/login` (Public) - Authenticate credentials. Returns user object and JWT.
- `POST /auth/logout` (Protected) - Invalidates the current JWT token.
- `POST /auth/refresh` (Protected) - Refreshes the token expiry and returns a new JWT.
- `GET /auth/me` (Protected) - Returns details of the currently authenticated user.

### Orders Endpoints
- `GET /orders` (Protected) - Fetch paginated orders belonging to the user. Supports `?status=pending` query filter.
- `POST /orders` (Protected) - Creates a new order. Calculates order total dynamically from the items array.
- `GET /orders/{id}` (Protected) - Returns detail of an order owned by the user.
- `PUT /orders/{id}` (Protected) - Updates order details (notes, items) *only if* status is `pending`. Recalculates total.
- `POST /orders/{id}/confirm` (Protected) - Transitions order status from `pending` to `confirmed` (ready for payment).
- `DELETE /orders/{id}` (Protected) - Deletes an order (and its items) *only if* it has no payments (BR-02).

### Payments Endpoints
- `POST /orders/{orderId}/payments` (Protected) - Initiates a payment attempt for the order. Returns transaction details.
- `GET /orders/{orderId}/payments` (Protected) - Lists paginated payment history for the order.
- `GET /orders/{orderId}/payments/{id}` (Protected) - Returns detail of a payment transaction.

---

## 📥 Postman Collection

A pre-configured Postman Collection is provided for easy API testing:
* **Location:** `docs/postman/OrderPaymentAPI.postman_collection.json`
* **Features:**
  - Automatically captures the JWT bearer token on registration, login, and refresh, updating the `{{token}}` variable dynamically.
  - Automatically generates unique random `idempotency_key` strings on each payment attempt.
# tocaan-task
