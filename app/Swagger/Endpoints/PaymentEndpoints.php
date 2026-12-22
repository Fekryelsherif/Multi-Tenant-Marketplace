<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Payments", description="Payments endpoints")
 */
class PaymentEndpoints
{
    /**
     * @OA\Get(
     *     path="/api/admin/offline-payments",
     *     operationId="get_api_admin_offline_payments",
     *     summary="Index — MarkAsPaid",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_offline_payments() {}

    /**
     * @OA\Post(
     *     path="/api/admin/offline-payments/{id}/mark-paid",
     *     operationId="post_api_admin_offline_payments_id_mark_paid",
     *     summary="Mark paid — MarkAsPaid",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/MarkPaidRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_admin_offline_payments_id_mark_paid() {}

    /**
     * @OA\Post(
     *     path="/api/payments/createPaymentIntent",
     *     operationId="post_api_payments_createPaymentIntent",
     *     summary="Create payment intent — PaymentIntentPay",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionPaymentIntentRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_payments_createPaymentIntent() {}

    /**
     * @OA\Post(
     *     path="/api/payments/verifyPayment",
     *     operationId="post_api_payments_verifyPayment",
     *     summary="Verify payment — PaymentIntentPay",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/VerifyPaymentRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_payments_verifyPayment() {}

    /**
     * @OA\Post(
     *     path="/api/payments/confirmPayment",
     *     operationId="post_api_payments_confirmPayment",
     *     summary="Confirm payment — PaymentIntentPay",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ConfirmPaymentRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_payments_confirmPayment() {}

    /**
     * @OA\Post(
     *     path="/api/payments/orders/payment-intent/create",
     *     operationId="post_api_payments_orders_payment_intent_create",
     *     summary="Create payment intent — OrderPaymentIntentPay",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/OrderPaymentIntentRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_payments_orders_payment_intent_create() {}

    /**
     * @OA\Post(
     *     path="/api/payments/orders/payment-intent/confirm",
     *     operationId="post_api_payments_orders_payment_intent_confirm",
     *     summary="Confirm payment — OrderPaymentIntentPay",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ConfirmPaymentRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_payments_orders_payment_intent_confirm() {}

    /**
     * @OA\Get(
     *     path="/api/payments/tenant/payment-history",
     *     operationId="get_api_payments_tenant_payment_history",
     *     summary="Index — PaymentHistory",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_payments_tenant_payment_history() {}

    /**
     * @OA\Get(
     *     path="/api/payments/payment-methods",
     *     operationId="get_api_payments_payment_methods",
     *     summary="Methods — PaymentHistory",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_payments_payment_methods() {}

    /**
     * @OA\Post(
     *     path="/api/offline-payments/orders",
     *     operationId="post_api_offline_payments_orders",
     *     summary="Request offline — OrderOfflinePayment",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/OrderOfflinePaymentRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_offline_payments_orders() {}

    /**
     * @OA\Get(
     *     path="/api/tenant-admin/offline-payments/orders",
     *     operationId="get_api_tenant_admin_offline_payments_orders",
     *     summary="Index — OrderMarkAsPaid",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_admin_offline_payments_orders() {}

    /**
     * @OA\Post(
     *     path="/api/tenant-admin/offline-payments/{id}/mark-paid",
     *     operationId="post_api_tenant_admin_offline_payments_id_mark_paid",
     *     summary="Mark paid — OrderMarkAsPaid",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/MarkPaidRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenant_admin_offline_payments_id_mark_paid() {}

    /**
     * @OA\Post(
     *     path="/api/webhook/orders/stripe",
     *     operationId="post_api_webhook_orders_stripe",
     *     summary="Handle stripe — OrderWebhook",
     *     tags={"Payments"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/StripeWebhookRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_webhook_orders_stripe() {}

    /**
     * @OA\Post(
     *     path="/api/manual-payment-complete/{paymentIntentId}",
     *     operationId="post_api_manual_payment_complete_paymentIntentId",
     *     summary="Manual complete payment — OrderWebhook",
     *     tags={"Payments"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="paymentIntentId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_manual_payment_complete_paymentIntentId() {}

}
