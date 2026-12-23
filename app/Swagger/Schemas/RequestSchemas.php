<?php

namespace App\Swagger\Schemas;

/**
 * @OA\Schema(schema="RegisterRequest", type="object", title="RegisterRequest", required={"fname","lname","email","password","password_confirmation"},
 *     @OA\Property(property="fname", type="string", example="Ahmed"),
 *     @OA\Property(property="lname", type="string", example="Fekry"),
 *     @OA\Property(property="email", type="string", format="email", example="customer@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="phone", type="string", example="+201000000000"),
 * )
 * @OA\Schema(schema="LoginRequest", type="object", title="LoginRequest", required={"email","password"},
 *     @OA\Property(property="email", type="string", format="email", example="customer@marketplace.test"),
 *     @OA\Property(property="password", type="string", format="password", example="Demo@Marketplace2026!"),
 * )
 * @OA\Schema(schema="ForgotPasswordRequest", type="object", title="ForgotPasswordRequest", required={"email"},
 *     @OA\Property(property="email", type="string", format="email", example="user@example.test"),
 * )
 * @OA\Schema(schema="ResetPasswordRequest", type="object", title="ResetPasswordRequest", required={"password","password_confirmation"},
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 * )
 * @OA\Schema(schema="AdminUserStoreRequest", type="object", title="AdminUserStoreRequest", required={"fname","lname","email","password","password_confirmation","type"},
 *     @OA\Property(property="fname", type="string", example="Ahmed"),
 *     @OA\Property(property="lname", type="string", example="Fekry"),
 *     @OA\Property(property="email", type="string", format="email", example="provider@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="type", type="string", enum={"service_provider","customer","tenant_admin","super_admin"}, example="service_provider"),
 *     @OA\Property(property="phone", type="string", example="+201000000000"),
 * )
 * @OA\Schema(schema="AdminUserUpdateRequest", type="object", title="AdminUserUpdateRequest",
 *     @OA\Property(property="fname", type="string"),
 *     @OA\Property(property="lname", type="string"),
 *     @OA\Property(property="email", type="string", format="email", example="provider@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="type", type="string", enum={"service_provider","customer","tenant_admin","super_admin"}, example="service_provider"),
 *     @OA\Property(property="phone", type="string"),
 * )
 * @OA\Schema(schema="TenantAdminStoreRequest", type="object", title="TenantAdminStoreRequest", required={"fname","lname","email","password","password_confirmation"},
 *     @OA\Property(property="fname", type="string", example="Ahmed"),
 *     @OA\Property(property="lname", type="string", example="Fekry"),
 *     @OA\Property(property="email", type="string", format="email", example="tenant-admin@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="phone", type="string"),
 * )
 * @OA\Schema(schema="TenantAdminUpdateRequest", type="object", title="TenantAdminUpdateRequest",
 *     @OA\Property(property="fname", type="string"),
 *     @OA\Property(property="lname", type="string"),
 *     @OA\Property(property="phone", type="string"),
 *     @OA\Property(property="email", type="string", format="email", example="tenant-admin@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="tenant_id", type="integer"),
 * )
 * @OA\Schema(schema="CategoryStoreRequest", type="object", title="CategoryStoreRequest", required={"name"},
 *     @OA\Property(property="name", type="string", example="Consulting"),
 *     @OA\Property(property="description", type="string"),
 * )
 * @OA\Schema(schema="CategoryUpdateRequest", type="object", title="CategoryUpdateRequest",
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="description", type="string"),
 * )
 * @OA\Schema(schema="ServiceStoreRequest", type="object", title="ServiceStoreRequest", required={"name","base_price"},
 *     @OA\Property(property="name", type="string", example="Business consultation"),
 *     @OA\Property(property="description", type="string"),
 *     @OA\Property(property="base_price", type="number", example=500),
 *     @OA\Property(property="category_id", type="integer"),
 *     @OA\Property(property="provider_id", type="integer"),
 *     @OA\Property(property="images", type="array", @OA\Items(type="string", format="binary")),
 * )
 * @OA\Schema(schema="ServiceUpdateRequest", type="object", title="ServiceUpdateRequest",
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="description", type="string"),
 *     @OA\Property(property="base_price", type="number"),
 *     @OA\Property(property="is_active", type="boolean"),
 *     @OA\Property(property="category_id", type="integer"),
 *     @OA\Property(property="images", type="array", @OA\Items(type="string", format="binary")),
 *     @OA\Property(property="replace_images", type="boolean"),
 *     @OA\Property(property="provider_id", type="integer"),
 * )
 * @OA\Schema(schema="CouponStoreRequest", type="object", title="CouponStoreRequest", required={"service_id","code","type","value"},
 *     @OA\Property(property="service_id", type="integer", example=1),
 *     @OA\Property(property="code", type="string", example="WELCOME10"),
 *     @OA\Property(property="type", type="string", enum={"percentage","fixed"}, example="percentage"),
 *     @OA\Property(property="value", type="number", example=10),
 *     @OA\Property(property="usage_limit", type="integer"),
 *     @OA\Property(property="starts_at", type="string", format="date-time", example="2026-12-22T00:00:00Z"),
 *     @OA\Property(property="expires_at", type="string", format="date-time", example="2027-01-22T00:00:00Z"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="CouponUpdateRequest", type="object", title="CouponUpdateRequest",
 *     @OA\Property(property="service_id", type="integer"),
 *     @OA\Property(property="code", type="string"),
 *     @OA\Property(property="type", type="string", enum={"percentage","fixed"}, example="percentage"),
 *     @OA\Property(property="value", type="number"),
 *     @OA\Property(property="usage_limit", type="integer"),
 *     @OA\Property(property="starts_at", type="string", format="date-time", example="2026-12-22T00:00:00Z"),
 *     @OA\Property(property="expires_at", type="string", format="date-time", example="2027-01-22T00:00:00Z"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="SubscriptionPlanStoreRequest", type="object", title="SubscriptionPlanStoreRequest", required={"name","price","duration_in_days"},
 *     @OA\Property(property="name", type="string", example="Growth"),
 *     @OA\Property(property="price", type="number", example=999),
 *     @OA\Property(property="duration_in_days", type="integer", example=30),
 *     @OA\Property(property="description", type="string"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="SubscriptionPlanUpdateRequest", type="object", title="SubscriptionPlanUpdateRequest",
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="price", type="number"),
 *     @OA\Property(property="duration_in_days", type="integer"),
 *     @OA\Property(property="description", type="string"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="CommissionRateStoreRequest", type="object", title="CommissionRateStoreRequest", required={"rate"},
 *     @OA\Property(property="rate", type="number", example=10),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="CommissionRateUpdateRequest", type="object", title="CommissionRateUpdateRequest",
 *     @OA\Property(property="rate", type="number"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="VatStoreRequest", type="object", title="VatStoreRequest", required={"rate"},
 *     @OA\Property(property="rate", type="number", example=15),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="VatUpdateRequest", type="object", title="VatUpdateRequest",
 *     @OA\Property(property="rate", type="number"),
 *     @OA\Property(property="is_active", type="boolean"),
 * )
 * @OA\Schema(schema="TenantAdminRegistrationRequest", type="object", title="TenantAdminRegistrationRequest", required={"fname","lname","email","password","password_confirmation","tenant_id"},
 *     @OA\Property(property="fname", type="string", example="Ahmed"),
 *     @OA\Property(property="lname", type="string", example="Fekry"),
 *     @OA\Property(property="email", type="string", format="email", example="tenant-admin@example.test"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="ChangeMe@123"),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 * )
 * @OA\Schema(schema="SubscriptionRenewRequest", type="object", title="SubscriptionRenewRequest",
 *     @OA\Property(property="payment_method", type="string", enum={"stripe","offline"}, example="stripe"),
 *     @OA\Property(property="auto_renew", type="boolean"),
 * )
 * @OA\Schema(schema="SubscriptionStatusRequest", type="object", title="SubscriptionStatusRequest", required={"status"},
 *     @OA\Property(property="status", type="string", enum={"active","cancelled","expired","pending"}, example="active"),
 * )
 * @OA\Schema(schema="SubscriptionPaymentStatusRequest", type="object", title="SubscriptionPaymentStatusRequest", required={"payment_status"},
 *     @OA\Property(property="payment_status", type="string", enum={"paid","unpaid","pending"}, example="paid"),
 * )
 * @OA\Schema(schema="MarkPaidRequest", type="object", title="MarkPaidRequest",
 *     @OA\Property(property="admin_note", type="string"),
 *     @OA\Property(property="admin_reference", type="string"),
 * )
 * @OA\Schema(schema="TenantOfflinePaymentRequest", type="object", title="TenantOfflinePaymentRequest", required={"phone"},
 *     @OA\Property(property="tenant_subscription_id", type="integer"),
 *     @OA\Property(property="phone", type="string", example="+201000000000"),
 *     @OA\Property(property="whatsapp", type="string"),
 *     @OA\Property(property="notes", type="string"),
 * )
 * @OA\Schema(schema="SubscriptionPaymentIntentRequest", type="object", title="SubscriptionPaymentIntentRequest", required={"subscription_id"},
 *     @OA\Property(property="subscription_id", type="integer", example=1),
 * )
 * @OA\Schema(schema="ConfirmPaymentRequest", type="object", title="ConfirmPaymentRequest", required={"payment_id","payment_method"},
 *     @OA\Property(property="payment_id", type="integer", example=1),
 *     @OA\Property(property="payment_method", type="string", enum={"card","apple_pay","mada","cash_on_delivery"}, example="card"),
 *     @OA\Property(property="notes", type="string"),
 * )
 * @OA\Schema(schema="VerifyPaymentRequest", type="object", title="VerifyPaymentRequest", required={"payment_intent_id"},
 *     @OA\Property(property="payment_intent_id", type="string", example="pi_example"),
 * )
 * @OA\Schema(schema="OrderStoreRequest", type="object", title="OrderStoreRequest", required={"service_id","payment_method"},
 *     @OA\Property(property="service_id", type="integer", example=1),
 *     @OA\Property(property="notes", type="string"),
 *     @OA\Property(property="payment_method", type="string", enum={"stripe","offline"}, example="stripe"),
 *     @OA\Property(property="quantity", type="integer", example=1),
 * )
 * @OA\Schema(schema="OrderUpdateRequest", type="object", title="OrderUpdateRequest",
 *     @OA\Property(property="notes", type="string"),
 *     @OA\Property(property="quantity", type="integer"),
 *     @OA\Property(property="payment_method", type="string", enum={"stripe","offline"}, example="stripe"),
 * )
 * @OA\Schema(schema="RefundRequest", type="object", title="RefundRequest",
 *     @OA\Property(property="reason", type="string"),
 * )
 * @OA\Schema(schema="OrderPaymentIntentRequest", type="object", title="OrderPaymentIntentRequest", required={"order_id"},
 *     @OA\Property(property="order_id", type="integer", example=1),
 * )
 * @OA\Schema(schema="OrderOfflinePaymentRequest", type="object", title="OrderOfflinePaymentRequest", required={"order_id","phone"},
 *     @OA\Property(property="order_id", type="integer", example=1),
 *     @OA\Property(property="phone", type="string", example="+201000000000"),
 *     @OA\Property(property="whatsapp", type="string"),
 *     @OA\Property(property="notes", type="string"),
 * )
 * @OA\Schema(schema="SupportTicketRequest", type="object", title="SupportTicketRequest",
 *     @OA\Property(property="subject", type="string"),
 *     @OA\Property(property="problem", type="string"),
 *     @OA\Property(property="suggestion", type="string"),
 * )
 * @OA\Schema(schema="ProfileUpdateRequest", type="object", title="ProfileUpdateRequest",
 *     @OA\Property(property="fname", type="string"),
 *     @OA\Property(property="lname", type="string"),
 *     @OA\Property(property="email", type="string", format="email", example="user@example.test"),
 *     @OA\Property(property="phone", type="string"),
 *     @OA\Property(property="password", type="string", format="password", example="ChangeMe@123"),
 * )
 * @OA\Schema(schema="StripeWebhookRequest", type="object", title="StripeWebhookRequest", required={"id","type","data"},
 *     @OA\Property(property="id", type="string", example="evt_example"),
 *     @OA\Property(property="type", type="string", example="payment_intent.succeeded"),
 *     @OA\Property(property="data", type="object"),
 * )
 * @OA\Schema(schema="TenantRegistrationRequest", type="object", title="TenantRegistrationRequest", required={"tenant","plan_id","payment_method"},
 *     @OA\Property(property="tenant", type="object", required={"name","domain"},
 *         @OA\Property(property="name", type="string", example="Demo Marketplace"),
 *         @OA\Property(property="domain", type="string", example="demo.example.test"),
 *         @OA\Property(property="slug", type="string", example="demo-marketplace"),
 *         @OA\Property(property="settings", type="object")
 *     ),
 *     @OA\Property(property="plan_id", type="integer", example=1),
 *     @OA\Property(property="payment_method", type="string", enum={"stripe","offline"}, example="offline"),
 *     @OA\Property(property="auto_renew", type="boolean", example=false)
 * )
 * @OA\Schema(schema="ApiResponse", type="object", title="ApiResponse",
 *     @OA\Property(property="message", type="string", example="Success"),
 *     @OA\Property(property="data", type="object")
 * )
 * @OA\Schema(schema="ErrorResponse", type="object", title="ErrorResponse",
 *     @OA\Property(property="message", type="string", example="Unauthenticated")
 * )
 */
class RequestSchemas {}
