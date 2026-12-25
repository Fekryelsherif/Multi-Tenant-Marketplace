<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Multi-Tenant Marketplace API',
    description: 'Shared-database multi-tenant marketplace API with tenant subscriptions, catalog services, orders, commissions, VAT, coupons, wallets, invoices, offline payments, and Stripe PaymentIntents.',
    contact: new OA\Contact(name: 'Ahmed Fekry', url: 'https://github.com/Fekryelsherif')
)]
#[OA\Server(url: '/', description: 'Configured API server')]
#[OA\SecurityScheme(securityScheme: 'sanctumAuth', type: 'http', scheme: 'bearer', bearerFormat: 'Sanctum')]
class SwaggerInfo {}
