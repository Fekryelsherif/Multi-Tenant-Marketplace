<?php

namespace App\Swagger;

/**
 * @OA\OpenApi(
 *     @OA\Info(
 *         title="Multi-Tenant Marketplace API",
 *         version="1.0.0",
 *         description="Shared-database multi-tenant marketplace API with tenant subscriptions, catalog services, orders, commissions, VAT, coupons, wallets, invoices, offline payments, and Stripe PaymentIntents.",
 *         @OA\Contact(
 *             name="Ahmed Fekry",
 *             url="https://github.com/Fekryelsherif"
 *         )
 *     ),
 *     @OA\Server(
 *         url=L5_SWAGGER_CONST_HOST,
 *         description="Configured API server"
 *     )
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctumAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Sanctum"
 * )
 */
class SwaggerInfo {}
