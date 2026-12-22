<?php

namespace App\Services;

use App\Events\SubscriptionExpiredEvent;
use App\Events\SubscriptionReminderEvent;
use App\Events\SubscriptionUpdated;
use App\Events\TenantRegistered;
use App\Models\TenantSubscription;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\Payments\PaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantRegistrationService
{
    public function __construct(
        protected TenantRepositoryInterface $tenantRepo,
        protected SubscriptionPlanRepositoryInterface $planRepo,
        protected TenantSubscriptionRepositoryInterface $subscriptionRepo,
        protected PaymentService $paymentService
    ) {}


    public function registerTenantWithSubscription(array $tenantData, int $planId, string $paymentMethod, bool $autoRenew = false): array
    {
        [$tenant, $subscription] = DB::transaction(function () use ($tenantData, $planId, $paymentMethod, $autoRenew) {

            $plan = $this->planRepo->find($planId);
            if (! $plan) {
                throw new \InvalidArgumentException('Subscription plan not found');
            }

            $tenant = $this->tenantRepo->create([
                'name'     => $tenantData['name'],
                'slug'     => $tenantData['slug'] ?? Str::slug($tenantData['name']),
                'domain'   => $tenantData['domain'],
                'settings' => $tenantData['settings'] ?? [],
                'is_active'=> $tenantData['is_active'] ?? true,
            ]);

            $start = Carbon::today();
            $end   = $start->copy()->addDays($plan->duration_in_days);

            $subscription = $this->subscriptionRepo->create([
                'tenant_id'      => $tenant->id,
                'plan_id'        => $plan->id,
                'status'         => 'pending',
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'auto_renew'     => $autoRenew,
                'start_date'     => $start,
                'end_date'       => $end,
            ]);

            return [$tenant, $subscription];
        });

        $paymentResult = null;
        $amount = (float) $this->planRepo->find($planId)->price;

        if ($amount > 0) {

            $paymentResult = $this->paymentService->createPaymentIntent($paymentMethod, [
               'amount'       => $amount,
                'currency'     => 'EGP',
                'tenant_id'    => $subscription->tenant_id,
                'type'         => 'subscription',
                'reference_id' => $subscription->id,'product_name' => "Subscription {$subscription->plan->name}",
            ]);

            $this->subscriptionRepo->update($subscription, [
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod,
                'payment_data'   => $this->sanitizePaymentResult($paymentResult),
                'status'         => 'pending',
            ]);
        } else {
            // free plan
            $this->subscriptionRepo->update($subscription, [
                'payment_status' => 'paid',
                'status'         => 'active',
            ]);
        }

        event(new TenantRegistered($tenant, $subscription->refresh()));

        return [
            'tenant' => [
                'id' => $tenant->id,
                'name'=> $tenant->name
            ],
            'subscription' => [
                'id'             => $subscription->id,
                'status'         => $subscription->status,
                'payment_status' => $subscription->payment_status,
            ],
            'payment' => $paymentResult,
        ];
    }


    /**
     * Renew subscription using unified payment service
     */
    public function renew(TenantSubscription $subscription, string $paymentMethod, bool $autoRenew): TenantSubscription
    {
        $plan   = $subscription->plan;
        $amount = (float) $plan->price;

        $this->subscriptionRepo->update($subscription, [
            'status'         => 'pending',
            'payment_method' => $paymentMethod,
            'auto_renew'     => $autoRenew,
        ]);

        if ($amount > 0) {

            $paymentResult = $this->paymentService->createPaymentIntent($paymentMethod, [
                'amount'       => $amount,
                'currency'     => 'EGP',
                'tenant_id'    => $subscription->tenant_id,
                'type'         => 'subscription',
                'reference_id' => $subscription->id,
                'product_name' => "Subscription {$plan->name}",
            ]);

            $this->subscriptionRepo->update($subscription, [
                'payment_status' => 'pending',
                'payment_data'   => $this->sanitizePaymentResult($paymentResult),
            ]);
        } else {
            $this->subscriptionRepo->update($subscription, [
                'payment_status' => 'paid',
                'status'         => 'active',
            ]);
        }

        event(new SubscriptionUpdated($subscription, 'renew'));
        return $subscription->refresh();
    }



    /** Cancellation */
    public function cancel(TenantSubscription $subscription): TenantSubscription
    {
        $subscription = $this->subscriptionRepo->update($subscription, [
            'status'     => 'cancelled',
            'auto_renew' => false,
        ]);

        event(new SubscriptionUpdated($subscription, 'cancel'));
        return $subscription;
    }


    /** Send reminder for soon-to-expire subscriptions */
    public function sendExpiringReminders(): void
    {
        $subscriptions = $this->subscriptionRepo->getAllExpiringSoon(3);

        foreach ($subscriptions as $subscription) {
            $this->subscriptionRepo->update($subscription, [
                'reminder_sent_at' => Carbon::now(),
                'grace_end_date'   => $subscription->end_date->copy()->addDays(5),
            ]);

            event(new SubscriptionReminderEvent($subscription));
        }
    }


    /** Expire subscriptions after grace period */
    public function expireSubscriptions(): void
    {
        $subscriptions = $this->subscriptionRepo->getAllExpiredWithGrace();
        $today = Carbon::today();

        foreach ($subscriptions as $subscription) {
            if ($subscription->grace_end_date && $today->gt($subscription->grace_end_date)) {
                $this->subscriptionRepo->update($subscription, [
                    'status' => 'expired'
                ]);

                event(new SubscriptionExpiredEvent($subscription));
            }
        }
    }

    private function sanitizePaymentResult($result): ?array
    {
        if ($result === null) return null;
        $data = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (array) $result);
        $strip = function ($value) use (&$strip) {
            if (!is_array($value)) return $value;
            unset($value['client_secret']);
            return array_map($strip, $value);
        };
        return $strip($data);
    }
}
