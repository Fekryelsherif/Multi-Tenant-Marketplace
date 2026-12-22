<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Invoices & Wallet", description="Invoices & Wallet endpoints")
 */
class InvoiceWalletEndpoints
{
    /**
     * @OA\Get(
     *     path="/api/tenant/invoices",
     *     operationId="get_api_tenant_invoices",
     *     summary="Index — Invoice",
     *     tags={"Invoices & Wallet"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_invoices() {}

    /**
     * @OA\Get(
     *     path="/api/tenant/invoices/{id}",
     *     operationId="get_api_tenant_invoices_id",
     *     summary="Show — Invoice",
     *     tags={"Invoices & Wallet"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_invoices_id() {}

    /**
     * @OA\Get(
     *     path="/api/transactions/wallet",
     *     operationId="get_api_transactions_wallet",
     *     summary="My wallet — Wallet",
     *     tags={"Invoices & Wallet"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_transactions_wallet() {}

    /**
     * @OA\Get(
     *     path="/api/transactions/wallet/tenant",
     *     operationId="get_api_transactions_wallet_tenant",
     *     summary="Tenant — Wallet",
     *     tags={"Invoices & Wallet"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_transactions_wallet_tenant() {}

    /**
     * @OA\Get(
     *     path="/api/transactions/wallet/provider",
     *     operationId="get_api_transactions_wallet_provider",
     *     summary="Provider — Wallet",
     *     tags={"Invoices & Wallet"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_transactions_wallet_provider() {}

}
