# Agent Rules — Order & Payment Management System

> This file is the **single source of truth** for any AI agent working on this project.
> Read this file in full before making any code changes.
> **Do NOT skip any section.**

---

## 🔴 Critical Working Rules (Non-Negotiable)

1. **ONE step at a time.** Implement exactly one step from the Implementation Roadmap, then STOP.
2. **Wait for explicit human approval** before proceeding to the next step. Never auto-continue.
3. **Explain design decisions** before generating any code for a step.
4. **Every class must have a Single Responsibility** (SRP). One class = one reason to change.
5. **Do NOT skip steps.** Steps must be executed in order as numbered in the roadmap.
6. **Ask before assuming.** If something within a step is ambiguous, ask the user before writing code.
7. **Follow PSR-12** code style on every file generated.
8. **Follow SOLID principles** on every design decision.

---

## 📍 Project Overview

**Project**: Laravel REST API — Order & Payment Management System
**Framework**: Laravel 11.x
**PHP Version**: 8.2+
**Database**: MySQL 8.x
**Auth**: JWT (`tymon/jwt-auth`)
**Code Style**: PSR-12
**Architecture**: Layered (Domain / Application / Infrastructure / Http)

---

## ✅ Current Progress

> Update this section after each completed step.

| Step | Title | Status |
|------|-------|--------|
| 1 | Project Bootstrap | ✅ Completed |
| 2 | Database Migrations | ✅ Completed |
| 3 | Enums & Value Objects | ✅ Completed |
| 4 | Models & Relationships | ✅ Completed |
| 5 | Model Factories & Seeders | ✅ Completed |
| 6 | JWT Authentication | ✅ Completed |
| 7 | Domain Exceptions & Base Handler | ✅ Completed |
| 8 | Contracts / Interfaces | ✅ Completed |
| 9 | Eloquent Repositories | ✅ Completed |
| 10 | Policies | ✅ Completed |
| 11 | DTOs | ✅ Completed |
| 12 | Order Service | ✅ Completed |
| 13 | Order HTTP Layer | ✅ Completed |
| 14 | Payment Config & Gateway Interface | ✅ Completed |
| 15 | Gateway Implementations | ✅ Completed |
| 16 | Gateway Factory | ✅ Completed |
| 17 | Payment Service | ✅ Completed |
| 18 | Payment HTTP Layer | ✅ Completed |
| 19 | ForceJson Middleware | ✅ Completed |
| 20 | Unit Tests | ✅ Completed |
| 21 | Feature Tests | ✅ Completed |
| 22 | Postman Collection | ✅ Completed |
| 23 | README Documentation | ✅ Completed |
| 24 | ApiResponse Trait | ✅ Completed |

**Status Key**: ⬜ Not Started | 🔄 In Progress | ✅ Completed | ⏸️ Awaiting Review

---

## 🏗️ Architecture Overview

### Layers

```
Http Layer        → Controllers, Form Requests, Resources, Middleware
                    (HTTP concerns ONLY — no business logic)

Application Layer → Services (OrderService, PaymentService)
                    (Orchestrates use cases — no HTTP, no DB drivers)

Domain Layer      → Models, Enums, DTOs, Contracts, Policies, Exceptions
                    (Business rules — zero awareness of HTTP or DB drivers)

Infrastructure    → Repositories, Payment Gateways, Gateway Factory
Layer               (Concrete implementations of Domain contracts)
```

### Key Design Patterns

- **Strategy Pattern**: `PaymentGatewayInterface` + concrete gateways (Stripe, PayPal, Mock)
- **Factory Pattern**: `PaymentGatewayFactory` selects gateway at runtime from config
- **Repository Pattern**: Wraps Eloquent queries; justified for complex, testable queries
- **DTO Pattern**: Typed data transfer between layers (no raw Request objects in Services)
- **Value Object**: `PaymentResult` — immutable, returned by all gateways

---

## 🗂️ Folder Structure

```
app/
├── Domain/
│   ├── Order/
│   │   ├── Models/           → Order.php, OrderItem.php
│   │   ├── Enums/            → OrderStatus.php
│   │   ├── DTOs/             → CreateOrderDTO.php, UpdateOrderDTO.php
│   │   ├── Contracts/        → OrderRepositoryInterface.php
│   │   └── Exceptions/       → OrderNotFoundException.php, OrderHasPaymentsException.php
│   └── Payment/
│       ├── Models/           → Payment.php
│       ├── Enums/            → PaymentStatus.php
│       ├── DTOs/             → PaymentDTO.php
│       ├── ValueObjects/     → PaymentResult.php
│       ├── Contracts/        → PaymentRepositoryInterface.php, PaymentGatewayInterface.php
│       └── Exceptions/       → PaymentNotAllowedException.php, DuplicatePaymentException.php,
│                                OverpaymentException.php, GatewayException.php
│
├── Application/
│   ├── Order/                → OrderService.php
│   └── Payment/              → PaymentService.php
│
├── Infrastructure/
│   ├── Repositories/         → EloquentOrderRepository.php, EloquentPaymentRepository.php
│   └── Payment/
│       ├── Gateways/         → StripeGateway.php, PayPalGateway.php, MockGateway.php
│       └── PaymentGatewayFactory.php
│
├── Http/
│   ├── Controllers/Api/      → AuthController.php, OrderController.php, PaymentController.php
│   ├── Requests/
│   │   ├── Auth/             → RegisterRequest.php, LoginRequest.php
│   │   ├── Order/            → StoreOrderRequest.php, UpdateOrderRequest.php
│   │   └── Payment/          → ProcessPaymentRequest.php
│   ├── Resources/            → OrderResource.php, OrderItemResource.php, PaymentResource.php
│   ├── Middleware/           → ForceJsonResponse.php
│   └── Policies/             → OrderPolicy.php, PaymentPolicy.php
│
└── Providers/
    ├── AppServiceProvider.php
    └── PaymentServiceProvider.php

config/
└── payment.php

database/
├── migrations/               → 4 migration files
├── factories/                → UserFactory, OrderFactory, OrderItemFactory, PaymentFactory
└── seeders/

routes/
└── api.php

tests/
├── Unit/
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
└── Feature/
    ├── Auth/
    ├── Order/
    └── Payment/

docs/
├── postman/
│   └── OrderPaymentAPI.postman_collection.json
└── README.md
```

---

## 🗄️ Database Schema

### `users`
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(255) | |
| email | VARCHAR(255) | UNIQUE |
| password | VARCHAR(255) | Hashed |
| email_verified_at | TIMESTAMP | NULLABLE |
| remember_token | VARCHAR(100) | NULLABLE |
| timestamps | | |

### `orders`
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| user_id | BIGINT UNSIGNED FK | → users.id |
| status | VARCHAR(20) | DEFAULT 'pending' |
| currency | CHAR(3) | DEFAULT 'USD' |
| total_amount | DECIMAL(10,2) | CHECK > 0 |
| notes | TEXT | NULLABLE |
| timestamps | | |
| deleted_at | TIMESTAMP | Soft delete |

### `order_items`
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| order_id | BIGINT UNSIGNED FK | → orders.id CASCADE |
| product_name | VARCHAR(255) | Price snapshot |
| quantity | SMALLINT UNSIGNED | CHECK > 0 |
| unit_price | DECIMAL(10,2) | Price snapshot |
| subtotal | DECIMAL(10,2) | quantity * unit_price |
| timestamps | | |

### `payments`
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| order_id | BIGINT UNSIGNED FK | → orders.id |
| user_id | BIGINT UNSIGNED FK | → users.id |
| gateway | VARCHAR(50) | e.g. 'stripe' |
| gateway_transaction_id | VARCHAR(255) | NULLABLE, UNIQUE |
| amount | DECIMAL(10,2) | |
| currency | CHAR(3) | |
| status | VARCHAR(20) | DEFAULT 'pending' |
| gateway_response | JSON | NULLABLE, raw response |
| idempotency_key | VARCHAR(255) | UNIQUE |
| paid_at | TIMESTAMP | NULLABLE |
| timestamps | | |

---

## 🌐 API Endpoints

Base URL: `/api/v1`
Auth Header: `Authorization: Bearer {token}`

### Auth
| Method | Endpoint | Auth | Purpose |
|--------|----------|------|---------|
| POST | /auth/register | No | Register |
| POST | /auth/login | No | Login → returns JWT |
| POST | /auth/logout | Yes | Invalidate token |
| POST | /auth/refresh | Yes | Refresh token |
| GET | /auth/me | Yes | Current user |

### Orders
| Method | Endpoint | Auth | Purpose |
|--------|----------|------|---------|
| GET | /orders | Yes | Paginated list (own orders) |
| POST | /orders | Yes | Create order with items |
| GET | /orders/{id} | Yes | Get order detail |
| PUT | /orders/{id} | Yes | Update order (pending only) |
| DELETE | /orders/{id} | Yes | Delete (no payments only) |
| POST | /orders/{id}/confirm | Yes | Confirm order |

### Payments
| Method | Endpoint | Auth | Purpose |
|--------|----------|------|---------|
| POST | /orders/{id}/payments | Yes | Process payment |
| GET | /orders/{id}/payments | Yes | List payments |
| GET | /orders/{id}/payments/{pid} | Yes | Payment detail |

---

## 📋 Business Rules (Never Violate These)

| ID | Rule |
|----|------|
| BR-01 | Payment only allowed on orders with status = `confirmed` |
| BR-02 | Order cannot be deleted if it has any payments |
| BR-03 | Order total must be > 0 |
| BR-04 | Only the order owner can view/modify/delete their order |
| BR-05 | Payment amount must not exceed remaining order balance |
| BR-06 | A fully paid order cannot be re-charged |
| BR-07 | Only enabled gateways (from config) may be used |
| BR-08 | Users cannot access other users' resources |

---

## 💳 Payment Gateway Rules

- All gateways implement `PaymentGatewayInterface`
- `PaymentGatewayFactory` resolves correct gateway from `config/payment.php`
- Adding a new gateway = **create class + add config entry ONLY** (no existing code changes)
- `MockGateway` is used in all tests (always returns success unless told otherwise)
- Gateway API keys come exclusively from `.env`

---

## 🔢 Enums

### `OrderStatus` (integer-backed enum)
```
1 = pending    → Initial state after creation
2 = confirmed  → Ready for payment
3 = cancelled  → Permanently cancelled
4 = completed  → Fully paid
```
**Valid transitions**: pending(1)→confirmed(2), pending(1)→cancelled(3), confirmed(2)→completed(4), confirmed(2)→cancelled(3) (no payments)

### `PaymentStatus` (integer-backed enum)
```
1 = pending     → Created, not yet sent to gateway
2 = processing  → Sent to gateway
3 = completed   → Gateway confirmed charge
4 = failed      → Gateway returned error
```

---

## ⚠️ HTTP Status Code Conventions

| Code | When |
|------|------|
| 200 | Success GET/PUT |
| 201 | Created POST |
| 204 | Deleted |
| 401 | Unauthenticated |
| 403 | Forbidden (not owner) |
| 404 | Not found |
| 409 | Conflict (duplicate payment) |
| 422 | Validation / business rule violation |
| 502 | Gateway error |
| 500 | Unexpected server error |

---

## 📦 Standard JSON Response Shapes

### Success
```json
{ "data": { ... } }
```

### Paginated
```json
{
  "data": [ ... ],
  "meta": { "current_page", "last_page", "per_page", "total" },
  "links": { "first", "last", "prev", "next" }
}
```

### Error
```json
{
  "message": "Human readable error",
  "errors": { "field": ["validation message"] },
  "code": "MACHINE_READABLE_CODE"
}
```

---

## 🧪 Testing Conventions

- **Unit tests**: Mock all dependencies. Test business logic in isolation.
- **Feature tests**: Full HTTP test through the stack. Use `RefreshDatabase` trait.
- **MockGateway**: Always use in tests. Never call real gateway APIs.
- Every business rule must have at least one dedicated test.
- Tests live in `tests/Unit/` and `tests/Feature/` matching the app folder structure.

---

## 📌 Implementation Roadmap Reference

Steps must be completed in this exact order:

1. Project Bootstrap
2. Database Migrations
3. Enums & Value Objects
4. Models & Relationships
5. Model Factories & Seeders
6. JWT Authentication
7. Domain Exceptions & Base Handler
8. Contracts / Interfaces
9. Eloquent Repositories
10. Policies
11. DTOs
12. Order Service
13. Order HTTP Layer
14. Payment Config & Gateway Interface
15. Gateway Implementations
16. Gateway Factory
17. Payment Service
18. Payment HTTP Layer
19. ForceJson Middleware
20. Unit Tests
21. Feature Tests
22. Postman Collection
23. README Documentation

---

*This file was generated as the master context document for this project.*
*Last updated: 2026-06-27*
