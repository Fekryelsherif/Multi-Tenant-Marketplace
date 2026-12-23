<?php

namespace Tests\Feature;

use App\Events\OrderRefundProcessed;
use App\Events\OrderRefundRequested;
use App\Listeners\NotifyRefundRequest;
use App\Listeners\SendRefundNotifications;
use App\Models\OfflinePayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OfflinePaymentService;
use App\Services\OrderService;
use App\Services\Payments\OfflineAdapter;
use App\Services\Payments\PaymentService;
use App\Services\Payments\StripeAdapter;
use App\Services\Payments\StripeWebhookService;
use App\Services\RefundService;
use App\Providers\EventServiceProvider;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class PaymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    private int $tenantId;
    private int $customerId;
    private int $providerId;
    private int $serviceId;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();
        TenantContext::clear();
        config([
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => 'whsec_test_signing_secret',
            'services.stripe.currency' => 'egp',
        ]);

        $this->tenantId = DB::table('tenants')->insertGetId([
            'name' => 'Tenant', 'slug' => 'tenant', 'domain' => 'tenant.test',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->customerId = $this->makeUser('customer', 'customer@test');
        $this->providerId = $this->makeUser('service_provider', 'provider@test');

        $categoryId = DB::table('categories')->insertGetId([
            'tenant_id' => $this->tenantId, 'name' => 'Cat',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->serviceId = DB::table('services')->insertGetId([
            'tenant_id' => $this->tenantId, 'provider_id' => $this->providerId,
            'category_id' => $categoryId, 'name' => 'Service', 'base_price' => 100,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    private function makeUser(string $type, string $email): int
    {
        return DB::table('users')->insertGetId([
            'fname' => 'A', 'lname' => 'B', 'email' => $email,
            'password' => Hash::make('password123'), 'type' => $type,
            'tenant_id' => $this->tenantId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeOrder(array $overrides = []): int
    {
        return DB::table('orders')->insertGetId(array_merge([
            'tenant_id' => $this->tenantId, 'customer_id' => $this->customerId,
            'service_id' => $this->serviceId, 'provider_id' => $this->providerId,
            'base_price' => 100, 'commission' => 10, 'vat' => 0, 'discount' => 0,
            'total_amount' => 110, 'status' => 'pending', 'settlement_status' => 'pending',
            'payment_method' => 'stripe', 'payment_status' => 'unpaid',
            'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
    }

    private function makePayment(int $orderId, array $overrides = []): int
    {
        return DB::table('payments')->insertGetId(array_merge([
            'tenant_id' => $this->tenantId, 'order_id' => $orderId,
            'tenant_subscription_id' => null, 'payment_intent_id' => 'pi_test_order',
            'payment_method' => 'stripe', 'status' => 'pending', 'amount' => 110,
            'currency' => 'EGP',
            'payment_data' => json_encode(['client_secret' => 'pi_test_order_secret_x']),
            'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
    }

    private function intent(string $type, int $referenceId, int $amountCents = 11000, string $currency = 'egp', string $id = 'pi_test_order'): array
    {
        return [
            'id' => $id, 'status' => 'succeeded', 'amount' => $amountCents,
            'amount_received' => $amountCents, 'currency' => $currency,
            'metadata' => [
                'type' => $type, 'reference_id' => (string) $referenceId,
                'tenant_id' => (string) $this->tenantId,
            ],
        ];
    }

    private function signedPayload(array $intent, string $eventId = 'evt_1'): array
    {
        $payload = json_encode([
            'id' => $eventId, 'type' => 'payment_intent.succeeded',
            'data' => ['object' => $intent],
        ]);
        $timestamp = time();
        $signature = 't='.$timestamp.',v1='.hash_hmac(
            'sha256', $timestamp.'.'.$payload, 'whsec_test_signing_secret'
        );

        return [$payload, $signature];
    }

    public function test_webhook_fails_closed_without_secret_or_valid_signature(): void
    {
        $service = app(StripeWebhookService::class);
        [$payload, $signature] = $this->signedPayload($this->intent('order', 1));

        config(['services.stripe.webhook_secret' => null]);
        $this->assertSame(503, $service->handleWebhook($payload, $signature)['status']);

        config(['services.stripe.webhook_secret' => 'whsec_test_signing_secret']);
        $this->assertSame(400, $service->handleWebhook($payload, null)['status']);
        $this->assertSame(400, $service->handleWebhook($payload, 't=1,v1=deadbeef')['status']);
        // The API secret must not verify webhooks.
        $timestamp = time();
        $wrong = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, 'sk_test_api_secret');
        $this->assertSame(400, $service->handleWebhook($payload, $wrong)['status']);
    }

    public function test_order_webhook_is_idempotent_and_credits_wallet_once(): void
    {
        $orderId = $this->makeOrder();
        $this->makePayment($orderId);
        $service = app(StripeWebhookService::class);
        [$payload, $signature] = $this->signedPayload($this->intent('order', $orderId));

        $first = $service->handleWebhook($payload, $signature);
        $second = $service->handleWebhook($payload, $signature);

        $this->assertSame(200, $first['status']);
        $this->assertTrue($first['body']['processed']);
        $this->assertTrue($second['body']['duplicate']);
        $this->assertSame('paid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame('succeeded', DB::table('payments')->value('status'));
        $this->assertSame(1, DB::table('stripe_events')->count());
        $this->assertSame(3, DB::table('wallet_transactions')->where('order_id', $orderId)->count());
    }

    public function test_webhook_rejects_amount_and_currency_mismatch(): void
    {
        $orderId = $this->makeOrder();
        $this->makePayment($orderId);
        $service = app(StripeWebhookService::class);

        [$payload, $signature] = $this->signedPayload($this->intent('order', $orderId, 9999), 'evt_amount');
        $this->assertSame(422, $service->handleWebhook($payload, $signature)['status']);

        [$payload, $signature] = $this->signedPayload($this->intent('order', $orderId, 11000, 'usd'), 'evt_currency');
        $this->assertSame(422, $service->handleWebhook($payload, $signature)['status']);

        $this->assertSame('unpaid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame(0, DB::table('wallet_transactions')->count());
        $this->assertSame(0, DB::table('stripe_events')->count());
    }

    public function test_subscription_webhook_activates_once(): void
    {
        $planId = DB::table('subscription_plans')->insertGetId([
            'name' => 'Monthly', 'price' => 300, 'duration_in_days' => 30,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $subscriptionId = DB::table('tenant_subscriptions')->insertGetId([
            'tenant_id' => $this->tenantId, 'plan_id' => $planId, 'status' => 'pending',
            'payment_method' => 'stripe', 'payment_status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'tenant_id' => $this->tenantId, 'order_id' => null,
            'tenant_subscription_id' => $subscriptionId, 'payment_intent_id' => 'pi_test_sub',
            'payment_method' => 'stripe', 'status' => 'pending', 'amount' => 300,
            'currency' => 'EGP', 'payment_data' => json_encode([]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $service = app(StripeWebhookService::class);
        $intent = $this->intent('subscription', $subscriptionId, 30000, 'egp', 'pi_test_sub');
        [$payload, $signature] = $this->signedPayload($intent, 'evt_sub_1');
        $this->assertTrue($service->handleWebhook($payload, $signature)['body']['processed']);
        $endDate = DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('end_date');

        // A different event id for the same intent must not extend again.
        [$payload, $signature] = $this->signedPayload($intent, 'evt_sub_2');
        $this->assertTrue($service->handleWebhook($payload, $signature)['body']['duplicate']);
        $this->assertSame('active', DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('status'));
        $this->assertSame($endDate, DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('end_date'));
    }

    public function test_client_secret_only_returned_to_order_owner(): void
    {
        $orderId = $this->makeOrder();
        $paymentId = $this->makePayment($orderId);
        $owner = User::findOrFail($this->customerId);
        $stranger = User::findOrFail($this->makeUser('customer', 'stranger@test'));

        $this->actingAs($stranger, 'sanctum')
            ->postJson('/api/payments/orders/payment-intent/confirm', [
                'payment_id' => $paymentId, 'payment_method' => 'card',
            ])
            ->assertForbidden()
            ->assertJsonMissing(['client_secret' => 'pi_test_order_secret_x']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/payments/orders/payment-intent/confirm', [
                'payment_id' => $paymentId, 'payment_method' => 'card',
            ])
            ->assertOk()
            ->assertJsonPath('currency', 'EGP')
            ->assertJsonPath('client_secret', 'pi_test_order_secret_x');
    }

    public function test_manual_complete_enforces_ownership_and_configuration(): void
    {
        $orderId = $this->makeOrder();
        $paymentId = $this->makePayment($orderId);
        $owner = User::findOrFail($this->customerId);
        $stranger = User::findOrFail($this->makeUser('customer', 'stranger2@test'));

        $this->actingAs($stranger, 'sanctum')
            ->postJson('/api/manual-payment-complete/'.$paymentId)
            ->assertForbidden();

        // Owner, but Stripe secret is not configured: fail closed.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/manual-payment-complete/pi_test_order')
            ->assertStatus(503);
    }

    public function test_create_payment_intent_reuses_pending_and_sends_idempotency_key(): void
    {
        config(['services.stripe.secret' => 'sk_test_fake']);
        $orderId = $this->makeOrder();

        $adapter = new class extends StripeAdapter
        {
            public int $calls = 0;
            public ?string $key = null;

            public function createIntent(array $data): array
            {
                $this->calls++;
                $this->key = $data['idempotency_key'] ?? null;

                return [
                    'id' => 'pi_created', 'status' => 'requires_payment_method',
                    'amount' => 11000, 'currency' => 'egp',
                    'client_secret' => 'pi_created_secret_x',
                    'metadata' => [
                        'type' => 'order', 'reference_id' => (string) $data['reference_id'],
                        'tenant_id' => (string) $data['tenant_id'],
                    ],
                ];
            }
        };

        $service = new PaymentService($adapter, new OfflineAdapter());
        $data = [
            'tenant_id' => $this->tenantId, 'reference_id' => $orderId,
            'type' => 'order', 'amount' => 110, 'currency' => 'EGP',
            'idempotency_key' => 'client-retry-key',
        ];

        $first = $service->createPaymentIntent('stripe', $data);
        $second = $service->createPaymentIntent('stripe', $data);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $adapter->calls);
        $this->assertNotEmpty($adapter->key);
        $this->assertSame('EGP', $first->currency);
        $this->assertSame(1, Payment::withoutGlobalScopes()->count());
    }

    public function test_cents_rounding_and_currency_validation(): void
    {
        $this->assertSame(1999, StripeAdapter::toCents(19.99));
        $this->assertSame(11000, StripeAdapter::toCents('110.00'));
        $this->assertSame('egp', StripeAdapter::normalizeCurrency('EGP'));

        $this->expectException(InvalidArgumentException::class);
        StripeAdapter::normalizeCurrency('usd');
    }

    public function test_refund_request_then_process_is_idempotent_and_preserves_amounts(): void
    {
        $orderId = $this->makeOrder([
            'status' => 'paid', 'payment_status' => 'paid', 'paid_at' => now()->subDay(),
        ]);
        $this->makePayment($orderId, ['status' => 'succeeded', 'paid_at' => now()->subDay()]);
        foreach (['super_admin', 'provider', 'tenant'] as $type) {
            DB::table('wallet_transactions')->insert([
                'tenant_id' => $this->tenantId,
                'provider_id' => $type === 'provider' ? $this->providerId : null,
                'order_id' => $orderId, 'amount' => 10, 'type' => $type,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $service = app(RefundService::class);
        $order = Order::withoutGlobalScopes()->findOrFail($orderId);

        $requested = $service->requestRefund($order, $this->customerId, ['reason' => 'changed mind']);
        $this->assertSame('requested', $requested->refund_status);
        $this->assertSame('paid', $requested->status);

        // No Stripe secret configured: documented manual fallback.
        $processed = $service->processRefund($requested, $this->customerId);
        $again = $service->processRefund($processed, $this->customerId);

        $this->assertSame('refunded', $again->refund_status);
        $this->assertSame(110.0, (float) $again->total_amount);
        $this->assertSame(100.0, (float) $again->base_price);
        $data = json_decode($again->refund_request_data, true);
        $this->assertSame('manual', $data['gateway']);
        $this->assertSame('stripe_secret_not_configured', $data['fallback_reason']);
        // 3 original credits + exactly 3 reversals.
        $this->assertSame(6, DB::table('wallet_transactions')->where('order_id', $orderId)->count());
        $this->assertNotNull(DB::table('payments')->value('refunded_at'));
    }

    public function test_offline_request_dedupes_and_mark_paid_is_idempotent(): void
    {
        $orderId = $this->makeOrder(['payment_method' => 'offline']);
        $service = app(OfflinePaymentService::class);
        $payload = [
            'tenant_id' => $this->tenantId, 'order_id' => $orderId,
            'requested_by' => $this->customerId, 'phone' => '01000000000',
        ];

        $first = $service->createRequest($payload);
        $second = $service->createRequest($payload);
        $this->assertSame($first->id, $second->id);
        $this->assertSame('EGP', $first->currency);
        $this->assertSame($this->customerId, (int) $first->requested_by);

        $paid = $service->markAsPaid($first, ['admin_id' => $this->providerId, 'admin_reference' => 'REF-1']);
        $paidAgain = $service->markAsPaid($paid, ['admin_id' => $this->providerId]);

        $this->assertSame('paid', $paidAgain->status);
        $this->assertSame('paid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame(3, DB::table('wallet_transactions')->where('order_id', $orderId)->count());
        $adminData = json_decode($paidAgain->admin_data, true);
        $this->assertSame('REF-1', $adminData['admin_reference']);
    }

    public function test_rejected_offline_request_cannot_be_marked_paid(): void
    {
        $orderId = $this->makeOrder(['payment_method' => 'offline']);
        $offlineId = DB::table('offline_payments')->insertGetId([
            'tenant_id' => $this->tenantId, 'order_id' => $orderId,
            'requested_by' => $this->customerId, 'amount' => 110, 'currency' => 'EGP',
            'phone' => '01000000000', 'status' => 'rejected',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->expectException(RuntimeException::class);
        app(OfflinePaymentService::class)->markAsPaid(
            OfflinePayment::withoutGlobalScopes()->findOrFail($offlineId),
            ['admin_id' => $this->providerId]
        );
    }

    public function test_stripe_refund_is_called_once_with_idempotency_key(): void
    {
        config(['services.stripe.secret' => 'sk_test_fake']);
        $orderId = $this->makeOrder([
            'status' => 'paid', 'payment_status' => 'paid', 'paid_at' => now()->subDay(),
        ]);
        $this->makePayment($orderId, ['status' => 'succeeded', 'paid_at' => now()->subDay()]);

        $adapter = new class extends StripeAdapter
        {
            public int $calls = 0;
            public ?string $key = null;

            public function createRefund(string $paymentIntentId, float|int|string $amount, array $metadata, string $idempotencyKey): array
            {
                $this->calls++;
                $this->key = $idempotencyKey;

                return [
                    'id' => 're_test_1', 'status' => 'succeeded',
                    'amount' => self::toCents($amount), 'currency' => 'egp',
                ];
            }
        };

        $service = new RefundService(
            app(\App\Repositories\Contracts\OrderRepositoryInterface::class),
            app(\App\Repositories\Contracts\OrderItemRepositoryInterface::class),
            app(\App\Repositories\Contracts\InvoiceRepositoryInterface::class),
            app(\App\Repositories\Contracts\WalletTransactionRepositoryInterface::class),
            app(\App\Services\CouponUsageService::class),
            $adapter
        );

        $order = Order::withoutGlobalScopes()->findOrFail($orderId);
        $processed = $service->processRefund($order, $this->customerId);
        $service->processRefund($processed, $this->customerId);

        $this->assertSame(1, $adapter->calls);
        $this->assertSame('refund-order-'.$orderId.'-11000-egp', $adapter->key);
        $this->assertSame('re_test_1', $processed->stripe_refund_id);
        $data = json_decode($processed->refund_request_data, true);
        $this->assertSame('stripe', $data['gateway']);
    }

    public function test_offline_subscription_mark_paid_does_not_extend_twice(): void
    {
        $planId = DB::table('subscription_plans')->insertGetId([
            'name' => 'Monthly', 'price' => 300, 'duration_in_days' => 30,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $subscriptionId = DB::table('tenant_subscriptions')->insertGetId([
            'tenant_id' => $this->tenantId, 'plan_id' => $planId, 'status' => 'pending',
            'payment_method' => 'offline', 'payment_status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $service = app(OfflinePaymentService::class);
        $offline = $service->createRequest([
            'tenant_id' => $this->tenantId,
            'tenant_subscription_id' => $subscriptionId,
            'requested_by' => $this->customerId, 'phone' => '01000000000',
        ]);
        $this->assertSame(300.0, (float) $offline->amount);

        $service->markAsPaid($offline, ['admin_id' => $this->providerId]);
        $endDate = DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('end_date');
        $service->markAsPaid($offline->refresh(), ['admin_id' => $this->providerId]);

        $this->assertSame('active', DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('status'));
        $this->assertSame($endDate, DB::table('tenant_subscriptions')->where('id', $subscriptionId)->value('end_date'));
    }

    public function test_already_redeemed_coupon_is_not_discounted_again_or_blocking_webhook(): void
    {
        DB::table('commission_rates')->insert([
            'tenant_id' => $this->tenantId, 'rate' => 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('vats')->insert([
            'tenant_id' => $this->tenantId, 'rate' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $couponId = DB::table('coupons')->insertGetId([
            'tenant_id' => $this->tenantId, 'service_id' => $this->serviceId,
            'code' => 'DEMO10', 'type' => 'percentage', 'value' => 10,
            'usage_limit' => 100, 'used' => 1, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $previousOrderId = $this->makeOrder([
            'status' => 'paid', 'payment_status' => 'paid', 'discount' => 11,
            'total_amount' => 99,
        ]);
        DB::table('coupon_usages')->insert([
            'coupon_id' => $couponId, 'order_id' => $previousOrderId,
            'user_id' => $this->customerId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        TenantContext::set(Tenant::findOrFail($this->tenantId));
        $newOrder = app(OrderService::class)->createOrder([
            'tenant_id' => $this->tenantId,
            'customer_id' => $this->customerId,
            'service_id' => $this->serviceId,
            'provider_id' => $this->providerId,
            'quantity' => 1,
            'payment_method' => 'stripe',
        ]);
        TenantContext::clear();

        $this->assertSame(0.0, (float) $newOrder->discount);
        $this->assertSame(110.0, (float) $newOrder->total_amount);

        // A legacy order that was already priced with the redeemed coupon
        // must still settle after Stripe has collected the discounted total.
        $legacyOrderId = $this->makeOrder(['discount' => 11, 'total_amount' => 110]);
        $this->makePayment($legacyOrderId);
        [$payload, $signature] = $this->signedPayload(
            $this->intent('order', $legacyOrderId),
            'evt_coupon_already_used'
        );

        $result = app(StripeWebhookService::class)->handleWebhook($payload, $signature);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['processed']);
        $this->assertSame('paid', DB::table('orders')->where('id', $legacyOrderId)->value('payment_status'));
        $this->assertSame(3, DB::table('wallet_transactions')->where('order_id', $legacyOrderId)->count());
        $this->assertSame(1, DB::table('coupon_usages')->count());
        $this->assertSame(1, (int) DB::table('coupons')->where('id', $couponId)->value('used'));
    }

    public function test_refund_events_are_mapped_to_matching_listeners(): void
    {
        $provider = new EventServiceProvider($this->app);
        $property = new \ReflectionProperty($provider, 'listen');
        $property->setAccessible(true);
        $listen = $property->getValue($provider);

        $this->assertSame([NotifyRefundRequest::class], $listen[OrderRefundRequested::class] ?? null);
        $this->assertSame([SendRefundNotifications::class], $listen[OrderRefundProcessed::class] ?? null);
    }
}
