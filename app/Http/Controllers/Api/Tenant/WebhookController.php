<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Payments\StripeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Subscription Stripe webhook.
 *
 * This file previously declared a duplicate `OrderWebhookController` class
 * in the wrong namespace (App\Http\Controllers\Api), so the
 * App\Http\Controllers\Api\Tenant\WebhookController class imported by
 * routes/api.php did not exist and the subscription webhook logic was a
 * second, divergent copy (unsigned fallback, no idempotency, no amount /
 * currency / metadata validation).
 *
 * It is now the correct class and a thin delegate to the unified
 * StripeWebhookService, which already handles both order and subscription
 * PaymentIntents. No route change is required: the existing
 * POST /api/webhook/orders/stripe endpoint processes subscription intents
 * too. If a dedicated subscription endpoint is ever wanted, point it at
 * this controller's handleStripe method.
 */
class WebhookController extends Controller
{
    public function __construct(
        protected StripeWebhookService $webhookService,
    ) {
    }

    public function handleStripe(Request $request): JsonResponse
    {
        $result = $this->webhookService->handleWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        return response()->json($result['body'], $result['status']);
    }
}
