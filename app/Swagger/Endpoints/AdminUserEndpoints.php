<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Admin Users", description="Admin Users endpoints")
 */
class AdminUserEndpoints
{
    /**
     * @OA\Post(
     *     path="/api/admin-users",
     *     operationId="post_api_admin_users",
     *     summary="Store — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/AdminUserStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_admin_users() {}

    /**
     * @OA\Get(
     *     path="/api/admin-users",
     *     operationId="get_api_admin_users",
     *     summary="Index — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_users() {}

    /**
     * @OA\Get(
     *     path="/api/admin-users/providers",
     *     operationId="get_api_admin_users_providers",
     *     summary="Providers — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_users_providers() {}

    /**
     * @OA\Get(
     *     path="/api/admin-users/customers",
     *     operationId="get_api_admin_users_customers",
     *     summary="Customers — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_users_customers() {}

    /**
     * @OA\Get(
     *     path="/api/admin-users/{user}",
     *     operationId="get_api_admin_users_user",
     *     summary="Show — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_users_user() {}

    /**
     * @OA\Put(
     *     path="/api/admin-users/{user}",
     *     operationId="put_api_admin_users_user",
     *     summary="Update — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/AdminUserUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_admin_users_user() {}

    /**
     * @OA\Delete(
     *     path="/api/admin-users/{user}",
     *     operationId="delete_api_admin_users_user",
     *     summary="Destroy — AdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_admin_users_user() {}

    /**
     * @OA\Post(
     *     path="/api/admin/tenant-admins",
     *     operationId="post_api_admin_tenant_admins",
     *     summary="Store — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/TenantAdminStoreRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_admin_tenant_admins() {}

    /**
     * @OA\Get(
     *     path="/api/admin/tenant-admins",
     *     operationId="get_api_admin_tenant_admins",
     *     summary="Index — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_tenant_admins() {}

    /**
     * @OA\Get(
     *     path="/api/admin/tenant-admins/{user}",
     *     operationId="get_api_admin_tenant_admins_user",
     *     summary="Show — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_tenant_admins_user() {}

    /**
     * @OA\Put(
     *     path="/api/admin/tenant-admins/{user}",
     *     operationId="put_api_admin_tenant_admins_user",
     *     summary="Update — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/TenantAdminUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_admin_tenant_admins_user() {}

    /**
     * @OA\Delete(
     *     path="/api/admin/tenant-admins/{user}",
     *     operationId="delete_api_admin_tenant_admins_user",
     *     summary="Destroy — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_admin_tenant_admins_user() {}

    /**
     * @OA\Get(
     *     path="/api/admin/tenant-admin/exists",
     *     operationId="get_api_admin_tenant_admin_exists",
     *     summary="Exists tenant admin — SuperAdminUser",
     *     tags={"Admin Users"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_tenant_admin_exists() {}

}
