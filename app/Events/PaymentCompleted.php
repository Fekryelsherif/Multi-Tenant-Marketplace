<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentCompleted
{
    use Dispatchable, SerializesModels;

    public int $referenceId;
    public string $referenceType;
    public float $amount=0.0;
    public int $tenantId;
    public ?int $initiatorId;
    public string $initiatorType;
    public array $metadata;

    public function __construct(int $referenceId, string $referenceType, float $amount, int $tenantId, ?int $initiatorId, string $initiatorType, array $metadata = [])
    {
        $this->referenceId = $referenceId;
        $this->referenceType = $referenceType;
        $this->amount = $amount;
        $this->tenantId = $tenantId;
        $this->initiatorId = $initiatorId;
        $this->initiatorType = $initiatorType;
        $this->metadata = $metadata;
    }
}
