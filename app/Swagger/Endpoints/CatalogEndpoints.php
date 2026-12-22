<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Catalog", description="Catalog endpoints")
 */
class CatalogEndpoints
{
    /**
     * @OA\Post(
     *     path="/api/categories",
     *     operationId="post_api_categories",
     *     summary="Store — Category",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CategoryStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_categories() {}

    /**
     * @OA\Get(
     *     path="/api/categories",
     *     operationId="get_api_categories",
     *     summary="Index — Category",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_categories() {}

    /**
     * @OA\Get(
     *     path="/api/categories/{category}",
     *     operationId="get_api_categories_category",
     *     summary="Show — Category",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="category", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_categories_category() {}

    /**
     * @OA\Put(
     *     path="/api/categories/{category}",
     *     operationId="put_api_categories_category",
     *     summary="Update — Category",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="category", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CategoryUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_categories_category() {}

    /**
     * @OA\Delete(
     *     path="/api/categories/{category}",
     *     operationId="delete_api_categories_category",
     *     summary="Destroy — Category",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="category", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_categories_category() {}

    /**
     * @OA\Post(
     *     path="/api/services",
     *     operationId="post_api_services",
     *     summary="Store — Service",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="min_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="max_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(ref="#/components/schemas/ServiceStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_services() {}

    /**
     * @OA\Get(
     *     path="/api/services",
     *     operationId="get_api_services",
     *     summary="Index — Service",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="min_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="max_price", in="query", required=false, @OA\Schema(type="number")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_services() {}

    /**
     * @OA\Get(
     *     path="/api/services/{service}",
     *     operationId="get_api_services_service",
     *     summary="Show — Service",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="service", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_services_service() {}

    /**
     * @OA\Put(
     *     path="/api/services/{service}",
     *     operationId="put_api_services_service",
     *     summary="Update — Service",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="service", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(ref="#/components/schemas/ServiceUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_services_service() {}

    /**
     * @OA\Delete(
     *     path="/api/services/{service}",
     *     operationId="delete_api_services_service",
     *     summary="Destroy — Service",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="service", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_services_service() {}

    /**
     * @OA\Get(
     *     path="/api/coupons",
     *     operationId="get_api_coupons",
     *     summary="Index — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="service_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_coupons() {}

    /**
     * @OA\Post(
     *     path="/api/coupons",
     *     operationId="post_api_coupons",
     *     summary="Store — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="service_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CouponStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_coupons() {}

    /**
     * @OA\Get(
     *     path="/api/coupons/{id}",
     *     operationId="get_api_coupons_id",
     *     summary="Show — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_coupons_id() {}

    /**
     * @OA\Put(
     *     path="/api/coupons/{coupon}",
     *     operationId="put_api_coupons_coupon",
     *     summary="Update — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="coupon", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/CouponUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_coupons_coupon() {}

    /**
     * @OA\Delete(
     *     path="/api/coupons/{coupon}",
     *     operationId="delete_api_coupons_coupon",
     *     summary="Destroy — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="coupon", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_coupons_coupon() {}

    /**
     * @OA\Get(
     *     path="/api/coupons/{id}/usage",
     *     operationId="get_api_coupons_id_usage",
     *     summary="Usage — Coupon",
     *     tags={"Catalog"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_coupons_id_usage() {}

}
