<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Orders", description="Orders endpoints")
 */
class OrderEndpoints
{
    /**
     * @OA\Get(
     *     path="/api/tenant/orders",
     *     operationId="get_api_tenant_orders",
     *     summary="Index — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="customer_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="provider_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_orders() {}

    /**
     * @OA\Post(
     *     path="/api/tenant/orders",
     *     operationId="post_api_tenant_orders",
     *     summary="Store — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="customer_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="provider_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/OrderStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenant_orders() {}

    /**
     * @OA\Get(
     *     path="/api/tenant/orders/{order}",
     *     operationId="get_api_tenant_orders_order",
     *     summary="Show — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_orders_order() {}

    /**
     * @OA\Put(
     *     path="/api/tenant/orders/{order}",
     *     operationId="put_api_tenant_orders_order",
     *     summary="Update — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/OrderUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_tenant_orders_order() {}

    /**
     * @OA\Delete(
     *     path="/api/tenant/orders/{order}",
     *     operationId="delete_api_tenant_orders_order",
     *     summary="Destroy — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_tenant_orders_order() {}

    /**
     * @OA\Get(
     *     path="/api/tenant/my-orders",
     *     operationId="get_api_tenant_my_orders",
     *     summary="My orders — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_my_orders() {}

    /**
     * @OA\Post(
     *     path="/api/tenant/orders/{order}/request-refund",
     *     operationId="post_api_tenant_orders_order_request_refund",
     *     summary="Request refund — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/RefundRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenant_orders_order_request_refund() {}

    /**
     * @OA\Post(
     *     path="/api/tenant/orders/{order}/approve-refund",
     *     operationId="post_api_tenant_orders_order_approve_refund",
     *     summary="Approve refund — Order",
     *     tags={"Orders"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_tenant_orders_order_approve_refund() {}

}
