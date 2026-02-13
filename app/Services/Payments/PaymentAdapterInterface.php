<?php

namespace App\Services\Payments;

interface PaymentAdapterInterface
{
    public function getAdapterName(): string;

    public function createIntent(array $data): array;

    public function confirm(string $paymentIntentId, array $data = []): array;

    public function verify(string $paymentIntentId): array;

    public function cancel(string $paymentIntentId): array;
}