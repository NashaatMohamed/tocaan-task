# PROJECT_CONTEXT.md — Order & Payment Management System

> **Purpose**: Master reference document for any developer or AI agent working on this project.
> Read this before touching any file. This is the ground truth.

---

## ⚙️ Project Identity

| Property | Value |
|----------|-------|
| **Project Type** | Laravel REST API |
| **Framework** | Laravel 11.x |
| **PHP** | 8.2+ |
| **Database** | MySQL 8.x |
| **Authentication** | JWT via `tymon/jwt-auth` |
| **Code Style** | PSR-12 |
| **Architecture** | Layered (Domain / Application / Infrastructure / Http) |
| **Test Framework** | PHPUnit (Laravel built-in) |

---

## 🔴 Agent Working Protocol

Any AI agent continuing this project **MUST** follow these rules without exception:

```
RULE 1: Work on ONE step at a time from the Implementation Roadmap.
RULE 2: After completing a step, STOP and wait for human review/approval.
RULE 3: NEVER auto-continue to the next step.
RULE 4: Explain design decisions BEFORE generating any code.
RULE 5: Every class = Single Responsibility. One reason to change.
RULE 6: Steps execute in numbered order. No skipping.
RULE 7: Ask the user if anything is ambiguous. Never assume.
RULE 8: PSR-12 on every file. SOLID on every decision.
```

---

## 📍 Current Implementation Status

> **An agent picking up this project must update this table after completing each step.**

| Step | Title | Status | Notes |
|------|-------|--------|-------|
| 1 | Project Bootstrap | ✅ Completed | tymon/jwt-auth ^2.3, JWT_SECRET generated, provider registered |
| 2 | Database Migrations | ✅ Completed | 3 migrations: orders, order_items, payments. CHECK constraints via raw SQL |
| 3 | Enums & Value Objects | ✅ Completed | OrderStatus, PaymentStatus (int-backed), PaymentResult readonly VO |
| 4 | Models & Relationships | ✅ Completed | User+JWTSubject, Order+SoftDeletes, OrderItem, Payment with enum casts |
| 5 | Model Factories & Seeders | ✅ Completed | Seeder setup with test@example.com, Order/Item/Payment factories with custom states |
| 6 | JWT Authentication | ✅ Completed | AuthController + Form Requests, API routes configured under api/v1 with auth middleware, test suite passes |
| 7 | Domain Exceptions & Base Handler | ✅ Completed | Base DomainException class with self-rendering HTTP responses, concrete exceptions created and tested |
| 8 | Contracts / Interfaces | ✅ Completed | Repository and PaymentGateway interfaces defined, type-safety DTOs initialized |
| 9 | Eloquent Repositories | ✅ Completed | Eloquent repositories implemented, IoC container bindings registered, unit test suite passes |
| 10 | Policies | ✅ Completed | OrderPolicy and PaymentPolicy implemented, registered explicitly in AppServiceProvider, test suite passes |
| 11 | DTOs | ✅ Completed | CreateOrderDTO, UpdateOrderDTO, and PaymentDTO implemented as immutable readonly objects, unit test suite passes |
| 12 | Order Service | ✅ Completed | OrderService implemented with transaction-safe creates, updates, and deletes, unit test suite passes |
| 13 | Order HTTP Layer | ✅ Completed | OrderController endpoints mapped, validation Form Requests, JSON serialization resource arrays, feature test suite passes |
| 14 | Payment Config & Gateway Interface | ✅ Completed | payment.php config registered, dynamic PaymentServiceProvider bound, environment variables mapped |
| 15 | Gateway Implementations | ✅ Completed | Stripe, PayPal sandbox drivers, and MockGateway implemented and tested |
| 16 | Gateway Factory | ✅ Completed | PaymentGatewayFactory implemented and throws GatewayNotSupportedException on invalid inputs, unit test suite passes |
| 17 | Payment Service | ✅ Completed | PaymentService implemented with transaction-safe success and persistent audit failures, unit test suite passes |
| 18 | Payment HTTP Layer | ✅ Completed | PaymentController endpoints mapped, validation ProcessPaymentRequest, JSON serialization resource arrays, feature test suite passes |
| 19 | ForceJson Middleware | ✅ Completed | ForceJsonResponse middleware implemented, registered in bootstrap/app.php api group, feature test suite passes |
| 20 | Unit Tests | ✅ Completed | Domain, Application, and Infrastructure unit tests completed and verified, all pass |
| 21 | Feature Tests | ✅ Completed | Complete HTTP endpoints feature coverage (auth, orders, payments), edge cases validated, all pass |
| 22 | Postman Collection | ✅ Completed | Postman collection created under docs/postman/ including token-capture tests and default variables |
| 23 | README Documentation | ✅ Completed | Fully documented README.md covering setup, test commands, schemas, rules, and APIs |
| 24 | ApiResponse Trait | ✅ Completed | Implemented standard ApiResponse response structure (message, status_code, data), unit test suite passes |

**Status Key**: ⬜ Not Started | 🔄 In Progress | ✅ Completed | ⏸️ Awaiting Review

---

## 🏗️ Architecture — Layers & Responsibilities

### Layer 1: Http (Entry Point)
**Location**: `app/Http/`
**Contains**: Controllers, Form Requests, Resources, Middleware, Policies
**Rule**: HTTP concerns ONLY. Controllers are thin. No business logic here.

### Layer 2: Application (Use Cases)
**Location**: `app/Application/`
**Contains**: `OrderService`, `PaymentService`
**Rule**: Orchestrates domain objects. No HTTP context. No DB drivers directly.

### Layer 3: Domain (Business Logic)
**Location**: `app/Domain/`
**Contains**: Models, Enums, DTOs, Contracts (Interfaces), Exceptions
**Rule**: Zero awareness of HTTP or DB drivers. Pure PHP business rules.

### Layer 4: Infrastructure (External Concerns)
**Location**: `app/Infrastructure/`
**Contains**: Eloquent Repositories, Payment Gateways, Gateway Factory
**Rule**: Implements interfaces from Domain layer. Hides external dependencies.

---

## 📁 Complete Folder Structure

```
app/
├── Domain/
│   ├── Order/
│   │   ├── Models/
│   │   │   ├── Order.php
│   │   │   └── OrderItem.php
│   │   ├── Enums/
│   │   │   └── OrderStatus.php
│   │   ├── DTOs/
│   │   │   ├── CreateOrderDTO.php
│   │   │   └── UpdateOrderDTO.php
│   │   ├── Contracts/
│   │   │   └── OrderRepositoryInterface.php
│   │   └── Exceptions/
│   │       ├── OrderNotFoundException.php
│   │       └── OrderHasPaymentsException.php
│   └── Payment/
│       ├── Models/
│       │   └── Payment.php
│       ├── Enums/
│       │   └── PaymentStatus.php
│       ├── DTOs/
│       │   └── PaymentDTO.php
│       ├── ValueObjects/
│       │   └── PaymentResult.php
│       ├── Contracts/
│       │   ├── PaymentRepositoryInterface.php
│       │   └── PaymentGatewayInterface.php
│       └── Exceptions/
│           ├── PaymentNotAllowedException.php
│           ├── DuplicatePaymentException.php
│           ├── OverpaymentException.php
│           └── GatewayException.php
│
├── Application/
│   ├── Order/
│   │   └── OrderService.php
│   └── Payment/
│       └── PaymentService.php
│
├── Infrastructure/
│   ├── Repositories/
│   │   ├── EloquentOrderRepository.php
│   │   └── EloquentPaymentRepository.php
│   └── Payment/
│       ├── Gateways/
│       │   ├── StripeGateway.php
│       │   ├── PayPalGateway.php
│       │   └── MockGateway.php
│       └── PaymentGatewayFactory.php
│
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── AuthController.php
│   │       ├── OrderController.php
│   │       └── PaymentController.php
│   ├── Requests/
│   │   ├── Auth/
│   │   │   ├── RegisterRequest.php
│   │   │   └── LoginRequest.php
│   │   ├── Order/
│   │   │   ├── StoreOrderRequest.php
│   │   │   └── UpdateOrderRequest.php
│   │   └── Payment/
│   │       └── ProcessPaymentRequest.php
│   ├── Resources/
│   │   ├── OrderResource.php
│   │   ├── OrderItemResource.php
│   │   └── PaymentResource.php
│   ├── Middleware/
│   │   └── ForceJsonResponse.php
│   └── Policies/
│       ├── OrderPolicy.php
│       └── PaymentPolicy.php
│
└── Providers/
    ├── AppServiceProvider.php
    └── PaymentServiceProvider.php

config/
└── payment.php

database/
├── migrations/
│   ├── xxxx_create_users_table.php        (Laravel default — extend if needed)
│   ├── xxxx_create_orders_table.php
│   ├── xxxx_create_order_items_table.php
│   └── xxxx_create_payments_table.php
├── factories/
│   ├── UserFactory.php
│   ├── OrderFactory.php
│   ├── OrderItemFactory.php
│   └── PaymentFactory.php
└── seeders/
    └── DatabaseSeeder.php

routes/
└── api.php

tests/
├── Unit/
│   ├── Domain/
│   │   ├── OrderTest.php
│   │   └── PaymentTest.php
│   ├── Application/
│   │   ├── OrderServiceTest.php
│   │   └── PaymentServiceTest.php
│   └── Infrastructure/
│       └── PaymentGatewayFactoryTest.php
└── Feature/
    ├── Auth/
    │   ├── RegisterTest.php
    │   └── LoginTest.php
    ├── Order/
    │   ├── CreateOrderTest.php
    │   ├── ListOrdersTest.php
    │   ├── UpdateOrderTest.php
    │   ├── DeleteOrderTest.php
    │   └── ConfirmOrderTest.php
    └── Payment/
        ├── ProcessPaymentTest.php
        ├── ListPaymentsTest.php
        └── GatewayFailureTest.php

docs/
├── postman/
│   └── OrderPaymentAPI.postman_collection.json
└── README.md
```

---

## 🗄️ Database Design

### Table: `users`
| Column | Type | Constraint | Purpose |
|--------|------|-----------|---------|
| id | BIGINT UNSIGNED | PK, AI | Identifier |
| name | VARCHAR(255) | NOT NULL | Display name |
| email | VARCHAR(255) | NOT NULL, UNIQUE | Auth credential |
| password | VARCHAR(255) | NOT NULL | Hashed |
| email_verified_at | TIMESTAMP | NULLABLE | Future use |
| remember_token | VARCHAR(100) | NULLABLE | Laravel default |
| created_at / updated_at | TIMESTAMP | | Audit |

### Table: `orders`
| Column | Type | Constraint | Purpose |
|--------|------|-----------|---------|
| id | BIGINT UNSIGNED | PK, AI | Identifier |
| user_id | BIGINT UNSIGNED | FK→users, NOT NULL | Owner |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'pending' | State machine |
| currency | CHAR(3) | NOT NULL, DEFAULT 'USD' | ISO-4217 |
| total_amount | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Denormalized total |
| notes | TEXT | NULLABLE | Buyer notes |
| created_at / updated_at | TIMESTAMP | | Audit |
| deleted_at | TIMESTAMP | NULLABLE | Soft delete |

**Indexes**: `INDEX(user_id)`, `INDEX(status)`

### Table: `order_items`
| Column | Type | Constraint | Purpose |
|--------|------|-----------|---------|
| id | BIGINT UNSIGNED | PK, AI | Identifier |
| order_id | BIGINT UNSIGNED | FK→orders CASCADE | Parent order |
| product_name | VARCHAR(255) | NOT NULL | Price snapshot |
| quantity | SMALLINT UNSIGNED | NOT NULL, CHECK > 0 | Units |
| unit_price | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Price snapshot |
| subtotal | DECIMAL(10,2) | NOT NULL | qty × price |
| created_at / updated_at | TIMESTAMP | | Audit |

**Indexes**: `INDEX(order_id)`

### Table: `payments`
| Column | Type | Constraint | Purpose |
|--------|------|-----------|---------|
| id | BIGINT UNSIGNED | PK, AI | Identifier |
| order_id | BIGINT UNSIGNED | FK→orders, NOT NULL | Order being paid |
| user_id | BIGINT UNSIGNED | FK→users, NOT NULL | Who paid |
| gateway | VARCHAR(50) | NOT NULL | e.g. 'stripe' |
| gateway_transaction_id | VARCHAR(255) | NULLABLE, UNIQUE | External ref |
| amount | DECIMAL(10,2) | NOT NULL | Amount charged |
| currency | CHAR(3) | NOT NULL | ISO-4217 |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'pending' | Payment state |
| gateway_response | JSON | NULLABLE | Raw audit data |
| idempotency_key | VARCHAR(255) | NOT NULL, UNIQUE | Duplicate prevention |
| paid_at | TIMESTAMP | NULLABLE | Confirmed time |
| created_at / updated_at | TIMESTAMP | | Audit |

**Indexes**: `INDEX(order_id)`, `INDEX(user_id)`, `INDEX(status)`, `UNIQUE(idempotency_key)`, `UNIQUE(gateway_transaction_id)`

---

## 🌐 API Design

### Base URL: `/api/v1`
### Auth Header: `Authorization: Bearer {jwt_token}`

#### Auth Endpoints
| Method | URL | Auth | Response |
|--------|-----|------|---------|
| POST | /auth/register | No | 201 `{data: {user, token}}` |
| POST | /auth/login | No | 200 `{data: {token}}` |
| POST | /auth/logout | Yes | 200 `{message}` |
| POST | /auth/refresh | Yes | 200 `{data: {token}}` |
| GET | /auth/me | Yes | 200 `{data: {user}}` |

#### Order Endpoints
| Method | URL | Auth | Response |
|--------|-----|------|---------|
| GET | /orders | Yes | 200 paginated |
| POST | /orders | Yes | 201 order |
| GET | /orders/{id} | Yes | 200 order |
| PUT | /orders/{id} | Yes | 200 order |
| DELETE | /orders/{id} | Yes | 204 |
| POST | /orders/{id}/confirm | Yes | 200 order |

#### Payment Endpoints
| Method | URL | Auth | Response |
|--------|-----|------|---------|
| POST | /orders/{id}/payments | Yes | 201 payment |
| GET | /orders/{id}/payments | Yes | 200 paginated |
| GET | /orders/{id}/payments/{pid} | Yes | 200 payment |

---

## 📋 Business Rules

| ID | Rule | Enforcement Location |
|----|------|---------------------|
| BR-01 | Payment only for confirmed orders | `PaymentService` |
| BR-02 | No order delete if payments exist | `OrderService` |
| BR-03 | Order total > 0 | Migration CHECK + Validation |
| BR-04 | Only owner can modify/delete | `OrderPolicy` |
| BR-05 | Payment amount ≤ remaining balance | `PaymentService` |
| BR-06 | No re-charge of fully paid order | `PaymentService` |
| BR-07 | Only enabled gateways usable | `ProcessPaymentRequest` + `PaymentGatewayFactory` |
| BR-08 | Users cannot access others' data | `OrderPolicy`, `PaymentPolicy` |

---

## 💳 Payment Gateway Architecture

### Pattern: Strategy + Factory

```
PaymentGatewayInterface          ← Strategy interface (Domain/Payment/Contracts/)
    ├── StripeGateway            ← Concrete strategy (Infrastructure/Payment/Gateways/)
    ├── PayPalGateway            ← Concrete strategy
    └── MockGateway              ← Test strategy (never calls real APIs)

PaymentGatewayFactory            ← Selects strategy at runtime from config/payment.php
```

### Open/Closed Principle: Adding a New Gateway
1. Create `app/Infrastructure/Payment/Gateways/NewGateway.php` implementing `PaymentGatewayInterface`
2. Add entry to `config/payment.php` under `gateways.newgateway`
3. Add API keys to `.env` and `.env.example`
4. Add to `PAYMENT_GATEWAYS_ENABLED` in `.env`
5. **Zero changes to any existing file.**

### Payment Flow
```
Request → ProcessPaymentRequest (validate)
        → OrderPolicy (authorize)
        → PaymentController
        → PaymentService::processPayment(PaymentDTO)
            → Check BR-01: order.status === confirmed
            → Check idempotency_key uniqueness
            → Check BR-05: amount ≤ remaining balance
            → Create Payment record (status=pending)
            → PaymentGatewayFactory::resolve(gateway)
            → Update Payment (status=processing)
            → Gateway::charge(PaymentDTO) → PaymentResult
            → If success: update Payment (completed), check if order fully paid → completed
            → If failure: update Payment (failed), order remains confirmed (retryable)
        → PaymentResource → JSON response
```

---

## 🔢 Enums

### `OrderStatus` (PHP 8.1 Backed Enum — **integer**)
- `1` → `pending` — Initial state after creation
- `2` → `confirmed` — Ready for payment
- `3` → `cancelled` — Permanently cancelled
- `4` → `completed` — Fully paid and fulfilled

**Valid Transitions**:
- `pending(1)` → `confirmed(2)` ✅
- `pending(1)` → `cancelled(3)` ✅
- `confirmed(2)` → `completed(4)` ✅
- `confirmed(2)` → `cancelled(3)` ✅ (only if no payments)
- Any → `pending` ❌ (irreversible)

### `PaymentStatus` (PHP 8.1 Backed Enum — **integer**)
- `1` → `pending` — Not yet sent to gateway
- `2` → `processing` — Sent to gateway
- `3` → `completed` — Gateway confirmed charge
- `4` → `failed` — Gateway error

---

## 🌍 Environment Variables

| Variable | Required | Default | Description |
|----------|----------|---------|-------------|
| `JWT_SECRET` | Yes | — | `php artisan jwt:secret` |
| `JWT_TTL` | No | 60 | Token TTL in minutes |
| `PAYMENT_GATEWAY_DEFAULT` | No | stripe | Default gateway |
| `PAYMENT_GATEWAYS_ENABLED` | No | stripe,paypal | Enabled gateways |
| `STRIPE_KEY` | If stripe | — | Stripe publishable key |
| `STRIPE_SECRET` | If stripe | — | Stripe secret key |
| `PAYPAL_CLIENT_ID` | If paypal | — | PayPal client ID |
| `PAYPAL_CLIENT_SECRET` | If paypal | — | PayPal secret |
| `PAYPAL_MODE` | No | sandbox | `sandbox` or `live` |

---

## ⚠️ HTTP Status Code Conventions

| Code | Situation |
|------|-----------|
| 200 | Successful GET / PUT |
| 201 | Resource created (POST) |
| 204 | Successfully deleted |
| 401 | Unauthenticated / expired token |
| 403 | Forbidden — not the resource owner |
| 404 | Resource not found |
| 409 | Conflict — duplicate payment (idempotency) |
| 422 | Validation error OR business rule violation |
| 502 | Payment gateway error |
| 500 | Unexpected server error |

---

## 🧪 Testing Rules

- Unit tests live in `tests/Unit/` — mock ALL dependencies
- Feature tests live in `tests/Feature/` — use `RefreshDatabase` + real HTTP calls
- NEVER call real gateway APIs in tests — always use `MockGateway`
- Every BR-XX business rule must have a dedicated test case
- Every 4XX error case must have a dedicated test case

---

## 📌 Dependencies to Install

```bash
composer require tymon/jwt-auth
php artisan jwt:secret
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

---

*Document created: 2026-06-27*
*This is the canonical project context. All agents and developers must follow this document.*
