<?php

namespace App\Swagger\Endpoints;

/**
 * @OA\Tag(name="Authentication", description="Authentication endpoints")
 */
class AuthEndpoints
{
    /**
     * @OA\Post(
     *     path="/api/auth/register/customer",
     *     operationId="post_api_auth_register_customer",
     *     summary="Register customer — Auth",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/RegisterRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_register_customer() {}

    /**
     * @OA\Post(
     *     path="/api/auth/register/provider",
     *     operationId="post_api_auth_register_provider",
     *     summary="Register provider — Auth",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/RegisterRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_register_provider() {}

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     operationId="post_api_auth_login",
     *     summary="Login — Auth",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/LoginRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_login() {}

    /**
     * @OA\Post(
     *     path="/api/auth/logout",
     *     operationId="post_api_auth_logout",
     *     summary="Logout — Auth",
     *     tags={"Authentication"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_logout() {}

    /**
     * @OA\Post(
     *     path="/api/auth/forgot-password",
     *     operationId="post_api_auth_forgot_password",
     *     summary="Forgot password — Auth",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ForgotPasswordRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_forgot_password() {}

    /**
     * @OA\Get(
     *     path="/api/auth/reset-password/verify",
     *     operationId="get_api_auth_reset_password_verify",
     *     summary="Verify reset token — Auth",
     *     tags={"Authentication"},
     *     @OA\Parameter(name="email", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="token", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     * )
     */
    public function get_api_auth_reset_password_verify() {}

    /**
     * @OA\Post(
     *     path="/api/auth/reset-password",
     *     operationId="post_api_auth_reset_password",
     *     summary="Reset password — Auth",
     *     tags={"Authentication"},
     *     @OA\Parameter(name="Authorization", in="header", required=true, description="Bearer password-reset session token returned by verify endpoint", @OA\Schema(type="string", example="Bearer <reset-token>")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ResetPasswordRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     * )
     */
    public function post_api_auth_reset_password() {}

}
