<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Subscriptions", description="Subscriptions endpoints")
 */
class SubscriptionEndpoints
{
    /**
     * @OA\Get(
     *     path="/api/subscription-plans",
     *     operationId="get_api_subscription_plans",
     *     summary="Index — SubscriptionPlan",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_subscription_plans() {}

    /**
     * @OA\Post(
     *     path="/api/subscription-plans",
     *     operationId="post_api_subscription_plans",
     *     summary="Store — SubscriptionPlan",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionPlanStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_subscription_plans() {}

    /**
     * @OA\Get(
     *     path="/api/subscription-plans/{subscriptionPlan}",
     *     operationId="get_api_subscription_plans_subscriptionPlan",
     *     summary="Show — SubscriptionPlan",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscriptionPlan", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_subscription_plans_subscriptionPlan() {}

    /**
     * @OA\Put(
     *     path="/api/subscription-plans/{subscriptionPlan}",
     *     operationId="put_api_subscription_plans_subscriptionPlan",
     *     summary="Update — SubscriptionPlan",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscriptionPlan", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionPlanUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_subscription_plans_subscriptionPlan() {}

    /**
     * @OA\Delete(
     *     path="/api/subscription-plans/{subscriptionPlan}",
     *     operationId="delete_api_subscription_plans_subscriptionPlan",
     *     summary="Destroy — SubscriptionPlan",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscriptionPlan", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_subscription_plans_subscriptionPlan() {}

    /**
     * @OA\Get(
     *     path="/api/commission-rates",
     *     operationId="get_api_commission_rates",
     *     summary="Index — CommissionRate",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_commission_rates() {}

    /**
     * @OA\Post(
     *     path="/api/commission-rates",
     *     operationId="post_api_commission_rates",
     *     summary="Store — CommissionRate",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CommissionRateStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_commission_rates() {}

    /**
     * @OA\Get(
     *     path="/api/commission-rates/{commissionRate}",
     *     operationId="get_api_commission_rates_commissionRate",
     *     summary="Show — CommissionRate",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="commissionRate", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_commission_rates_commissionRate() {}

    /**
     * @OA\Put(
     *     path="/api/commission-rates/{commissionRate}",
     *     operationId="put_api_commission_rates_commissionRate",
     *     summary="Update — CommissionRate",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="commissionRate", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CommissionRateUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_commission_rates_commissionRate() {}

    /**
     * @OA\Delete(
     *     path="/api/commission-rates/{commissionRate}",
     *     operationId="delete_api_commission_rates_commissionRate",
     *     summary="Destroy — CommissionRate",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="commissionRate", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_commission_rates_commissionRate() {}

    /**
     * @OA\Get(
     *     path="/api/vats",
     *     operationId="get_api_vats",
     *     summary="Index — Vat",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_vats() {}

    /**
     * @OA\Post(
     *     path="/api/vats",
     *     operationId="post_api_vats",
     *     summary="Store — Vat",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/VatStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_vats() {}

    /**
     * @OA\Get(
     *     path="/api/vats/{vat}",
     *     operationId="get_api_vats_vat",
     *     summary="Show — Vat",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="vat", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_vats_vat() {}

    /**
     * @OA\Put(
     *     path="/api/vats/{vat}",
     *     operationId="put_api_vats_vat",
     *     summary="Update — Vat",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="vat", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/VatUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_vats_vat() {}

    /**
     * @OA\Delete(
     *     path="/api/vats/{vat}",
     *     operationId="delete_api_vats_vat",
     *     summary="Destroy — Vat",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="vat", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_vats_vat() {}

    /**
     * @OA\Post(
     *     path="/api/tenants/register",
     *     operationId="post_api_tenants_register",
     *     summary="Register — TenantRegistration",
     *     tags={"Subscriptions"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/TenantRegistrationRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenants_register() {}

    /**
     * @OA\Post(
     *     path="/api/tenants/register-admin",
     *     operationId="post_api_tenants_register_admin",
     *     summary="Register — TenantAdminRegistration",
     *     tags={"Subscriptions"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/TenantAdminRegistrationRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenants_register_admin() {}

    /**
     * @OA\Post(
     *     path="/api/tenants/{subscription}/renew",
     *     operationId="post_api_tenants_subscription_renew",
     *     summary="Renew — TenantRegistration",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionRenewRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenants_subscription_renew() {}

    /**
     * @OA\Post(
     *     path="/api/tenants/{subscription}/cancel",
     *     operationId="post_api_tenants_subscription_cancel",
     *     summary="Cancel — TenantRegistration",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenants_subscription_cancel() {}

    /**
     * @OA\Get(
     *     path="/api/admin/tenant-subscriptions",
     *     operationId="get_api_admin_tenant_subscriptions",
     *     summary="Index — SuperAdminTenant",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_tenant_subscriptions() {}

    /**
     * @OA\Get(
     *     path="/api/admin/tenant-subscriptions/{subscription}",
     *     operationId="get_api_admin_tenant_subscriptions_subscription",
     *     summary="Show — SuperAdminTenant",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_tenant_subscriptions_subscription() {}

    /**
     * @OA\Patch(
     *     path="/api/admin/tenant-subscriptions/{subscription}/status",
     *     operationId="patch_api_admin_tenant_subscriptions_subscription_status",
     *     summary="Update status — SuperAdminTenant",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionStatusRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function patch_api_admin_tenant_subscriptions_subscription_status() {}

    /**
     * @OA\Patch(
     *     path="/api/admin/tenant-subscriptions/{subscription}/payment-status",
     *     operationId="patch_api_admin_tenant_subscriptions_subscription_payment_status",
     *     summary="Update payment status — SuperAdminTenant",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SubscriptionPaymentStatusRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function patch_api_admin_tenant_subscriptions_subscription_payment_status() {}

    /**
     * @OA\Delete(
     *     path="/api/admin/tenant-subscriptions/{subscription}",
     *     operationId="delete_api_admin_tenant_subscriptions_subscription",
     *     summary="Destroy — SuperAdminTenant",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="subscription", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_admin_tenant_subscriptions_subscription() {}

    /**
     * @OA\Post(
     *     path="/api/tenants/offline-request",
     *     operationId="post_api_tenants_offline_request",
     *     summary="Request offline — OfflinePayment",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/TenantOfflinePaymentRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenants_offline_request() {}

    /**
     * @OA\Get(
     *     path="/api/tenant/subscriptions/reminders",
     *     operationId="get_api_tenant_subscriptions_reminders",
     *     summary="Get reminders — TenantRegistration",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_subscriptions_reminders() {}

    /**
     * @OA\Get(
     *     path="/api/tenant/subscriptions/expired",
     *     operationId="get_api_tenant_subscriptions_expired",
     *     summary="Get expired — TenantRegistration",
     *     tags={"Subscriptions"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_subscriptions_expired() {}

}
