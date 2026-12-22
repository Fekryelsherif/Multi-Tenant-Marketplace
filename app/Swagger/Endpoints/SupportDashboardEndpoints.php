<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Support, Dashboards & Profile", description="Support, Dashboards & Profile endpoints")
 */
class SupportDashboardEndpoints
{
    /**
     * @OA\Post(
     *     path="/api/support",
     *     operationId="post_api_support",
     *     summary="Create — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SupportTicketRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_support() {}

    /**
     * @OA\Post(
     *     path="/api/support/tenant-admin",
     *     operationId="post_api_support_tenant_admin",
     *     summary="Tenant admin create — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SupportTicketRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_support_tenant_admin() {}

    /**
     * @OA\Get(
     *     path="/api/support/tenant",
     *     operationId="get_api_support_tenant",
     *     summary="Index for tenant — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="tenant_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_support_tenant() {}

    /**
     * @OA\Get(
     *     path="/api/support/my",
     *     operationId="get_api_support_my",
     *     summary="My tickets — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_support_my() {}

    /**
     * @OA\Get(
     *     path="/api/support/admin/list-tickets",
     *     operationId="get_api_support_admin_list_tickets",
     *     summary="List all tickets — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_support_admin_list_tickets() {}

    /**
     * @OA\Get(
     *     path="/api/support/{id}",
     *     operationId="get_api_support_id",
     *     summary="Show — Support",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_support_id() {}

    /**
     * @OA\Get(
     *     path="/api/admin/dashboard",
     *     operationId="get_api_admin_dashboard",
     *     summary="Index — AdminDashboard",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_admin_dashboard() {}

    /**
     * @OA\Get(
     *     path="/api/tenant-admin/dashboard",
     *     operationId="get_api_tenant_admin_dashboard",
     *     summary="Index — TenantAdminDashboard",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_tenant_admin_dashboard() {}

    /**
     * @OA\Get(
     *     path="/api/service-provider/dashboard",
     *     operationId="get_api_service_provider_dashboard",
     *     summary="Index — ProviderDashboard",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_service_provider_dashboard() {}

    /**
     * @OA\Get(
     *     path="/api/customer/dashboard",
     *     operationId="get_api_customer_dashboard",
     *     summary="Index — CustomerDashboard",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_customer_dashboard() {}

    /**
     * @OA\Get(
     *     path="/api/profile",
     *     operationId="get_api_profile",
     *     summary="Show — UserProfile",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_profile() {}

    /**
     * @OA\Put(
     *     path="/api/profile",
     *     operationId="put_api_profile",
     *     summary="Update — UserProfile",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ProfileUpdateRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function put_api_profile() {}

    /**
     * @OA\Delete(
     *     path="/api/profile",
     *     operationId="delete_api_profile",
     *     summary="Delete — UserProfile",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function delete_api_profile() {}

    /**
     * @OA\Get(
     *     path="/api/notifications",
     *     operationId="get_api_notifications",
     *     summary="Index — Notification",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_notifications() {}

    /**
     * @OA\Get(
     *     path="/api/notifications/unread",
     *     operationId="get_api_notifications_unread",
     *     summary="Unread — Notification",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_notifications_unread() {}

    /**
     * @OA\Get(
     *     path="/api/notifications/unread-count",
     *     operationId="get_api_notifications_unread_count",
     *     summary="Unread count — Notification",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_notifications_unread_count() {}

    /**
     * @OA\Post(
     *     path="/api/notifications/{id}/read",
     *     operationId="post_api_notifications_id_read",
     *     summary="Mark as read — Notification",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_notifications_id_read() {}

    /**
     * @OA\Post(
     *     path="/api/notifications/read-all",
     *     operationId="post_api_notifications_read_all",
     *     summary="Mark all as read — Notification",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_notifications_read_all() {}

    /**
     * @OA\Get(
     *     path="/api/super-admin/audit-logs",
     *     operationId="get_api_super_admin_audit_logs",
     *     summary="Index — AuditLog",
     *     tags={"Support, Dashboards & Profile"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="action", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date_from", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="date_to", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function get_api_super_admin_audit_logs() {}

}
