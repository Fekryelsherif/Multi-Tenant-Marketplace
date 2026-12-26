# Multi-Tenant Marketplace API

[![Tests](https://github.com/Fekryelsherif/Multi-Tenant-Marketplace/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Fekryelsherif/Multi-Tenant-Marketplace/actions/workflows/tests.yml)

[Swagger](https://multi-tenant-marketplace-production.up.railway.app/api/documentation) · [CI](https://github.com/Fekryelsherif/Multi-Tenant-Marketplace/actions/workflows/tests.yml)

An API-first, multi-tenant marketplace backend built with Laravel. A platform
operator (super admin) hosts multiple tenants; each tenant has its own admin,
service providers, customers, categories, services, coupons, commission and
VAT settings, orders, invoices, and wallet history — all in one shared
database, separated by `tenant_id`.

The project covers the full commercial loop of a services marketplace:
tenant onboarding on a subscription plan, a tenant-scoped service catalog,
order pricing with commission/VAT/discounts, Stripe and offline payments,
wallet settlement between provider, tenant, and platform, refunds, PDF
invoices, notifications, support tickets, audit logs, and role-based
dashboards.

> **Status:** API-first backend with a small bundled Stripe Payment Element
> demo page. The marketplace API is designed to be consumed by a separate
> web or mobile client.

## Live Demo

Try the deployed API in Swagger:

- **API:** https://multi-tenant-marketplace-production.up.railway.app
- **Swagger:** https://multi-tenant-marketplace-production.up.railway.app/api/documentation
- **Stripe Payment Element demo:** https://multi-tenant-marketplace-production.up.railway.app/demo/payment

This is an **interactive sandbox** with demo-only data. You can log in,
browse each tenant's catalog, create an offline order, and open a support
ticket. Shared demo data may be changed by other visitors or reset; it
contains no real business or payment data. The first request may take longer
while the free Railway service wakes up.

All demo accounts use the password `Demo@Marketplace2026!`.

| Tenant | Role | Email |
| --- | --- | --- |
| Demo Alpha | Tenant Admin | `tenant-admin@marketplace.test` |
| Demo Alpha | Service Provider | `provider@marketplace.test` |
| Demo Alpha | Customer | `customer@marketplace.test` |
| Demo Beta | Tenant Admin | `beta-admin@marketplace.test` |
| Demo Beta | Service Provider | `beta-provider@marketplace.test` |
| Demo Beta | Customer | `beta-customer@marketplace.test` |

To try it:

1. Open Swagger and execute `POST /api/auth/login` with one of the demo
   accounts above.
2. Copy the returned Sanctum token, click **Authorize**, and enter it as the
   Bearer token.
3. Compare the Alpha and Beta accounts to see tenant isolation: each tenant
   sees only its own categories, services, orders, and invoices.
4. As an Alpha or Beta customer, create an order with
   `payment_method: "offline"` and open a support ticket.
5. Open the **Stripe Payment Element demo**, log in as a demo customer, and
   create or select an unpaid Stripe order. Pay in Stripe test mode with
   test card `4242 4242 4242 4242`, any future expiry date, and any CVC.
   Never use a real card in this public demo.

> **Payment note:** Stripe test mode is configured for this demo and the
> complete order flow has been live-tested: Payment Element confirmation,
> signed `payment_intent.succeeded` webhook delivery, order settlement,
> wallet transactions, invoice creation, duplicate-webhook idempotency,
> and a full Stripe refund with local wallet/invoice reversal. Card details
> are collected by Stripe and never pass through Laravel; the signed webhook
> remains the source of truth for marking an order paid. This is a test-mode
> sandbox, not a live-money production deployment.

## Highlights

- **Shared-database multi-tenancy** — tenant-owned models use a
  `BelongsToTenant` trait with a global `TenantScope`; the current tenant is
  held in a `TenantContext` and resolved by middleware (super admins select a
  tenant with the `X-Tenant-ID` header, tenant admins are matched against
  their tenant's domain).
- **Four roles** — `super_admin`, `tenant_admin`, `service_provider`, and
  `customer`, authorized through Laravel policies and gates.
- **Tenant subscriptions** — subscription plans, tenant registration with a
  plan, renewal/cancellation, expiry reminders with a grace period, and
  scheduled expiration.
- **Service catalog** — tenant-scoped categories and services with search and
  price filtering, pagination, and up to five uploaded images per service
  (stored on the public disk, with a main-image flag).
- **Order pricing engine** — base price + tenant commission, minus coupon
  discount, plus VAT, with each component stored on the order.
- **Two payment paths** — Stripe PaymentIntents (card) and offline payment
  requests that an admin approves manually, unified behind a payment adapter
  interface (`StripeAdapter` / `OfflineAdapter`).
- **Wallet settlement** — a paid order creates pending wallet transactions
  for the provider, the tenant, and the platform; a scheduled job releases
  them and marks the order settled.
- **Refunds** — refund requests within a 15-day window, approval flow,
  reversing wallet entries, invoice deactivation, and coupon-usage rollback.
- **Invoices** — an invoice is created when a payment completes, and its PDF
  is generated asynchronously by a queued job using DomPDF.
- **Events, queues, and notifications** — domain events (order created/paid,
  refund requested/processed, tenant registered, subscription updated,
  support ticket created, …) drive queued listeners that send mail, database,
  and broadcast-channel notifications.
- **Support tickets and audit logs** — tickets with a tenant snapshot, plus
  model-level audit logging of create/update/delete actions with
  before/after diffs.
- **Role dashboards** — summary cards, charts, and recent-activity tables for
  super admin, tenant admin, service provider, and customer.

## Roles

| Role | Scope | Typical responsibilities |
| --- | --- | --- |
| `super_admin` | Whole platform | Subscription plans, tenant subscriptions, tenant admins, offline subscription payments, audit logs, platform dashboard |
| `tenant_admin` | One tenant | Providers/customers of the tenant, categories, services, coupons, commission/VAT rates, offline order payments, refunds, tenant dashboard |
| `service_provider` | One tenant | Own services, own orders, provider wallet and dashboard |
| `customer` | One tenant | Browsing the tenant catalog, placing and paying for orders, refund requests, invoices, customer dashboard |

## Core Workflows

### 1. Tenant onboarding and subscription

1. A super admin creates subscription plans (`name`, `price`,
   `duration_in_days`).
2. A tenant registers with its name/domain and a chosen plan, paying by
   Stripe or offline. Tenant and subscription are created in a database
   transaction; free plans activate immediately, paid plans stay `pending`
   until payment completes.
3. A tenant admin account is registered for the tenant.
4. Subscriptions can be renewed or cancelled. A daily scheduled task sends
   expiry reminders (3 days ahead, with a 5-day grace period) and expires
   subscriptions after the grace period.

### 2. Catalog and ordering

1. Tenant admins/providers manage categories and services (with images);
   commission and VAT rates are configured per tenant, and coupons can be
   created per tenant and optionally linked to a service.
2. A customer places an order for a service in their tenant. The price is
   calculated server-side:

   ```text
   commission = base_price × commission_rate%
   subtotal   = base_price + commission
   discount   = coupon discount on subtotal (percentage or fixed, capped)
   vat        = (subtotal − discount) × vat_rate%
   total      = subtotal − discount + vat        (× quantity)
   ```

3. The order and its item are stored with the full price breakdown and start
   as `pending` / unpaid. Paid, completed, or refunded orders can no longer
   be deleted, and their quantity/payment method can no longer change.

### 3. Payment and settlement

- **Stripe:** the client creates a PaymentIntent for an order or a
  subscription, confirms it with Stripe.js using the returned client secret,
  and Stripe calls the webhook. On `payment_intent.succeeded` the payment,
  order/subscription, coupon usage, wallet entries, invoice, and
  notifications are processed from the PaymentIntent metadata
  (`type` = `order` or `subscription`, `reference_id`, `tenant_id`).
- **Offline:** the customer (for an order) or tenant admin (for a
  subscription) submits an offline payment request with contact details; an
  admin reviews pending requests and marks them paid, which activates the
  subscription or pays the order through the same completion flow.
- **Settlement:** paying an order records pending wallet transactions for
  the provider (base price minus discount), the tenant (the remaining
  share), and the platform (full amount). A scheduler task releases pending
  transactions and marks the order `settled`.
- **Invoice:** payment completion triggers invoice creation and a queued
  `GenerateInvoicePdf` job that renders a Blade template to PDF and stores
  it under `invoices/{tenant_id}/`.

### 4. Refunds and support

- A customer can request a refund within 15 days of payment; a tenant admin
  or super admin approves it. Processing reverses the wallet entries,
  deactivates the invoice, rolls back coupon usage, and zeroes the order
  amounts inside a transaction.
- Customers, providers, and tenant admins can open support tickets; tenant
  admins see their tenant's tickets and super admins see all tickets.
  Ticket creation notifies the relevant admins and confirms to the
  submitter.

## Modules

| Area | What it includes |
| --- | --- |
| Auth & profile | Customer/provider registration, login/logout, password reset, profile view/update/delete |
| Tenancy | Tenants, tenant admins, tenant resolution middleware, tenant scoping |
| Subscriptions | Plans, tenant subscriptions, renewal/cancellation, reminders, expiry |
| Catalog | Categories, services with images, search/price filters |
| Pricing | Commission rates, VAT rates, coupons and coupon usage |
| Orders | Order CRUD, my-orders, refund request/approval |
| Payments | Stripe PaymentIntents, offline requests and approval, payment history, webhooks |
| Wallet | Provider/tenant/platform transactions, scheduled release, settlement status |
| Invoices | Invoice listing/details, queued PDF generation |
| Engagement | Notifications (list, unread count, mark read), support tickets |
| Admin | User management, dashboards for all four roles, audit log search |

## Architecture

The codebase follows a layered structure with repository interfaces bound in
the service container:

```text
HTTP request
  → middleware (Sanctum auth, tenant resolution, throttling: 60 req/min)
  → controller (validation, policy authorization)
  → service (business rules, transactions, domain events)
  → repository interface → Eloquent repository
  → model (tenant scope, audit-log trait, relationships)

Domain events → queued listeners → notifications / invoice generation
Scheduler     → subscription reminders & expiry, wallet release
```

- **Controllers** (`app/Http/Controllers/Api`) are grouped by audience:
  `SuperAdmin`, `Tenant`, `Customer`, and `ServiceProvider`, plus shared
  controllers for auth, invoices, wallet, support, and notifications.
- **Services** (`app/Services`) hold the business logic: orders, payments,
  refunds, wallet, invoices, subscriptions, coupons, dashboards, and more.
- **Repositories** (`app/Repositories`) — 27 contracts with Eloquent
  implementations, bound in `AppServiceProvider`.
- **Policies** (`app/Policies`) — 14 policies covering services, orders,
  coupons, categories, users, plans, commission/VAT, subscriptions,
  invoices, payments, wallet, and support tickets, plus `isSuperAdmin` and
  `manageTenant` gates.
- **Multi-tenancy** — a single database; tenant-owned tables carry
  `tenant_id` foreign keys. Models using `BelongsToTenant` are filtered by a
  global scope and get `tenant_id` assigned on creation whenever a tenant
  context is active; several controllers and services also check tenant
  ownership explicitly.
- **Events & queues** — events in `app/Events`, listeners in
  `app/Listeners` (several queued), notifications in `app/Notifications`,
  and a queued PDF job in `app/Jobs`. A `jobs` table migration is included
  for the database queue driver.
- **Audit logging** — an `AuditLogTrait` records create/update/delete
  actions with before/after diffs (sensitive payload fields excluded).

## Tech Stack

Versions are the constraints declared in `composer.json` / `package.json`.

| Layer | Technology |
| --- | --- |
| Language | PHP `^8.3` |
| Framework | Laravel `^13.0` |
| API auth | Laravel Sanctum `^4.0` (personal access tokens) |
| Database | MySQL by default (`DB_CONNECTION=mysql`); one migration uses MySQL-specific `ENUM` alteration |
| Payments | Stripe PHP SDK `^19.0` (PaymentIntents + webhooks) |
| PDF | barryvdh/laravel-dompdf `^3.1` |
| Mail | Laravel mail (SMTP by default); Resend transport available via `resend/resend-laravel ^1.0` |
| Broadcasting | Pusher (`pusher/pusher-php-server ^7.2`, `pusher-js ^8.4`, Laravel Echo `^2.2`) — see limitations |
| HTTP client | Guzzle `^7.2` |
| API docs | L5-Swagger `^12.0` (OpenAPI annotations in `app/Swagger`) |
| Frontend assets | Vite `^5.0`, laravel-vite-plugin `^1.0`, Axios `^1.6` (scaffolding only) |
| Testing | PHPUnit `^12.0`, Mockery `^1.4`, Faker `^1.9` |
| Dev tools | Laravel Pint `^1.0`, Sail `^1.18`, Tinker `^3.0` |

## Getting Started

### Prerequisites

- PHP 8.3+ with the extensions Laravel 13 requires (including `pdo_mysql`)
- Composer
- MySQL 8 (or MariaDB)
- Node.js + npm (only if you want to build the Vite assets)
- A Stripe account (test keys) for card payments
- An SMTP server or Resend account for outgoing mail

### Installation

```bash
git clone https://github.com/Fekryelsherif/Multi-Tenant-Marketplace.git
cd Multi-Tenant-Marketplace

composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database, set the `DB_*` values in `.env` (see
[Environment](#environment)), then run migrations:

```bash
php artisan migrate
php artisan storage:link   # service images and invoice PDFs
php artisan serve
```

Optionally seed sample tenants and an initial admin account:

```bash
php artisan db:seed
```

> The seeders create sample tenants and an admin user with credentials
> defined in `database/seeders`. Review and change them before using the
> seeded data anywhere beyond local development.

### Background processes

Queued listeners, notifications, and invoice PDF generation need a queue
worker; subscription reminders/expiry and wallet release need the scheduler:

```bash
php artisan queue:work
php artisan schedule:run   # or add schedule:run to cron every minute
```

For local development you can keep `QUEUE_CONNECTION=sync`, but
`database` is recommended so queued work actually runs asynchronously
(the `jobs` and `failed_jobs` tables are migrated).

### API documentation (Swagger)

Generate the OpenAPI document and open Swagger UI:

```bash
php artisan l5-swagger:generate
php artisan serve
```

Then visit `http://localhost:8000/api/documentation`. The generated JSON is
served from `/docs?api-docs.json` with a same-origin server URL (`/`). Use the **Authorize** button with
a Sanctum bearer token for protected endpoints.

### Frontend assets (optional)

```bash
npm install
npm run dev     # or: npm run build
```

## Environment

`.env.example` covers the standard Laravel keys. The variables this project
actually relies on:

| Variable | Required | Purpose |
| --- | --- | --- |
| `APP_KEY`, `APP_URL` | Yes | Application key and base URL |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Yes | MySQL connection |
| `QUEUE_CONNECTION` | Yes | `database` recommended (`sync` for quick local runs) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | For mail | Password resets and email notifications |
| `RESEND_API_KEY` | If `MAIL_MAILER=resend` | Resend mail transport |
| `STRIPE_SECRET`, `STRIPE_PUBLIC`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_CURRENCY=egp` | For Stripe | Payment Element publishable key, server-side PaymentIntents, and signed webhook handling |
| `BROADCAST_DRIVER`, `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER` | Optional | Broadcast notifications via Pusher |
| `SANCTUM_STATEFUL_DOMAINS` | Optional | Only for cookie-based SPA authentication |

Only `STRIPE_PUBLIC` is exposed to the browser. Keep `STRIPE_SECRET` and
`STRIPE_WEBHOOK_SECRET` in the hosting dashboard and never commit them. For
the public Railway demo, register this Stripe test-mode webhook endpoint and
subscribe it to `payment_intent.succeeded`:

```text
https://multi-tenant-marketplace-production.up.railway.app/api/webhook/orders/stripe
```

For Stripe webhooks in local development, forward events to the webhook
endpoint, e.g. with the Stripe CLI:

```bash
stripe listen --forward-to http://localhost:8000/api/webhook/orders/stripe
```

## Authentication & Tenant Context

- Register as a customer or provider, then log in to receive a Sanctum
  personal access token. Send it as `Authorization: Bearer <token>` on
  protected endpoints. Logout deletes the current token.
- Password reset is a three-step API flow: request a reset link by email,
  verify the emailed token to receive a short-lived reset token, then submit
  the new password with that reset token as the bearer token.
- **Super admins** act inside a tenant by sending an `X-Tenant-ID` header;
  requests without it (outside exempt routes) are rejected.
- **Tenant admins** are matched to their tenant by request host: the
  tenant's `domain` must equal the host the API is called on, so tenant
  domains need to resolve to the application (locally, e.g. via your hosts
  file).

## API Overview

All endpoints are under the `/api` prefix. Most require a Sanctum token;
public endpoints are marked *(public)*. CRUD resources support the usual
`GET` (list/show), `POST`, `PUT`, and `DELETE` verbs unless noted.

### Auth & profile

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/auth/register/customer` *(public)* | Register a customer |
| POST | `/auth/register/provider` *(public)* | Register a service provider |
| POST | `/auth/login` *(public)* | Log in, returns user + token |
| POST | `/auth/logout` | Log out (revokes current token) |
| POST | `/auth/forgot-password` *(public)* | Send password reset link |
| GET | `/auth/reset-password/verify` *(public)* | Verify reset token, returns reset session token |
| POST | `/auth/reset-password` *(public)* | Set a new password |
| GET / PUT / DELETE | `/profile` | View, update, or delete own profile |

### Tenants & subscriptions

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/tenants/register` *(public)* | Register a tenant with a subscription plan |
| POST | `/tenants/register-admin` *(public)* | Register a tenant admin |
| POST | `/tenants/{subscription}/renew` | Renew a subscription |
| POST | `/tenants/{subscription}/cancel` | Cancel a subscription |
| GET / POST / PUT / DELETE | `/subscription-plans[/{id}]` | Manage subscription plans (super admin) |
| GET / PATCH / DELETE | `/admin/tenant-subscriptions[/{id}]` | List subscriptions, update status/payment status (super admin) |
| POST | `/tenants/offline-request` | Offline payment request for a subscription |
| GET | `/admin/offline-payments` | Pending offline subscription payments |
| POST | `/admin/offline-payments/{id}/mark-paid` | Approve an offline subscription payment |
| POST | `/payments/createPaymentIntent` | Create Stripe intent for a subscription |
| POST | `/payments/verifyPayment` · `/payments/confirmPayment` | Verify / confirm a subscription payment |

### Catalog & pricing

| Method | Endpoint | Description |
| --- | --- | --- |
| GET / POST / PUT / DELETE | `/categories[/{id}]` | Tenant categories |
| GET / POST / PUT / DELETE | `/services[/{id}]` | Tenant services (`search`, `min_price`, `max_price`, `per_page` filters; image uploads) |
| GET / POST / PUT / DELETE | `/coupons[/{id}]` | Coupons, plus `GET /coupons/{id}/usage` |
| GET / POST / PUT / DELETE | `/commission-rates[/{id}]` | Tenant commission rates |
| GET / POST / PUT / DELETE | `/vats[/{id}]` | Tenant VAT rates |

### Orders & payments

| Method | Endpoint | Description |
| --- | --- | --- |
| GET / POST | `/tenant/orders` | List orders (scoped by role) / create order |
| GET / PUT / DELETE | `/tenant/orders/{order}` | Order details, update, delete |
| GET | `/tenant/my-orders` | Current customer's orders |
| POST | `/tenant/orders/{order}/request-refund` | Request a refund |
| POST | `/tenant/orders/{order}/approve-refund` | Approve/process a refund |
| POST | `/payments/orders/payment-intent/create` | Create Stripe intent for an order |
| POST | `/payments/orders/payment-intent/confirm` | Get client secret to confirm an order payment |
| POST | `/offline-payments/orders` | Offline payment request for an order |
| GET | `/tenant-admin/offline-payments/orders` | Pending offline order payments |
| POST | `/tenant-admin/offline-payments/{id}/mark-paid` | Approve an offline order payment |
| POST | `/webhook/orders/stripe` *(public)* | Stripe webhook (orders and subscriptions) |
| GET | `/payments/tenant/payment-history` | Tenant payment history |
| GET | `/payments/payment-methods` | Available payment methods |

The subscription webhook controller delegates to the same signed, idempotent webhook service.

A second Stripe webhook route at `POST /webhooks/stripe` (web routes, CSRF-exempt) delegates to the same signed, idempotent webhook service.

### Wallet, invoices, dashboards, support

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/transactions/wallet` | Current user's wallet |
| GET | `/transactions/wallet/tenant` | Tenant wallet history |
| GET | `/transactions/wallet/provider` | Provider wallet history |
| GET | `/tenant/invoices[/{id}]` | Invoices visible to the current user |
| GET | `/admin/dashboard` | Super admin dashboard |
| GET | `/tenant-admin/dashboard` | Tenant admin dashboard |
| GET | `/service-provider/dashboard` | Provider dashboard |
| GET | `/customer/dashboard` | Customer dashboard |
| GET / POST / PUT / DELETE | `/admin-users[/{id}]`, `/admin/tenant-admins[/{id}]` | Manage tenant users / tenant admins |
| POST / GET | `/support`, `/support/tenant-admin`, `/support/my`, `/support/tenant`, `/support/admin/list-tickets`, `/support/{id}` | Support tickets |
| GET / POST | `/notifications`, `/notifications/unread`, `/notifications/unread-count`, `/notifications/{id}/read`, `/notifications/read-all` | Database notifications |
| GET | `/super-admin/audit-logs` | Search audit logs |

### Example requests

Log in:

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "your-password"}'
```

Register a tenant on a plan:

```bash
curl -X POST http://localhost:8000/api/tenants/register \
  -H "Content-Type: application/json" \
  -d '{
        "tenant": {"name": "Acme Services", "domain": "acme.example.test"},
        "plan_id": 1,
        "payment_method": "stripe",
        "auto_renew": false
      }'
```

Create an order (price is calculated server-side):

```bash
curl -X POST http://localhost:8000/api/tenant/orders \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"service_id": 1, "quantity": 1, "payment_method": "stripe"}'
```

## Testing

Feature tests cover authentication, fail-closed tenant isolation, public
tenant-admin registration and role-escalation guards, Stripe webhook
signature/idempotency, payment ownership, refund no-repeat behaviour, and
idempotent demo seeding. PHPUnit uses SQLite in-memory.

```bash
php artisan test
# or
vendor/bin/phpunit
```

## Deployment preparation

A `Dockerfile` (serversideup PHP 8.3 FPM + Nginx, port 8080) and
`.dockerignore` are included. Set secrets only in the hosting dashboard:
`APP_KEY`, database credentials, Stripe keys/webhook secret, admin and demo
account variables from `.env.example`. Demo/admin seeders are idempotent and
read passwords from environment variables; no demo credentials are published
in this README. On a sleeping free host, queues/scheduler work and locally
stored uploads/PDFs are not guaranteed to run or persist, so use sync queues
for a small demo or add a worker and external storage for production.

## Current Limitations

- **Backend only** — no client application is included; responses are plain
  JSON models/paginators (no API Resources yet).
- **Coupon redemption** — coupons are managed via CRUD and usage is tracked
  after payment, but the order payload does not accept a coupon code; the
  discount currently comes from a coupon linked to the ordered service.
- **Currency** — the demo/payment flow is intentionally EGP-only; per-tenant
  configurable currency is future work.
- **Real-time broadcasting** — notifications declare a broadcast channel and
  Pusher is configured, but `BroadcastServiceProvider` is commented out in
  `config/app.php`, so real-time delivery needs enabling and testing.
- **Settlement timing** — wallet release timing is effectively immediate
  (about a minute); a configurable hold period would be needed for real
  payout policies.
- **Dependency advisories** — review Composer security advisories and update
  packages with tests before production use.

## Roadmap

- [ ] Coupon-code redemption at checkout with validation
- [ ] Consistent, configurable currency per tenant
- [ ] API Resources and a consistent response envelope
- [ ] Enable and test Pusher broadcasting end to end
- [ ] Configurable wallet hold period and payout reporting
- [ ] External storage for uploads/invoice PDFs and a queue worker

## Author

**Ahmed Fekry** — Backend Developer (PHP / Laravel)

- GitHub: [github.com/Fekryelsherif](https://github.com/Fekryelsherif)
- LinkedIn: [linkedin.com/in/ahmed-fekry-7b862a217](https://www.linkedin.com/in/ahmed-fekry-7b862a217)
