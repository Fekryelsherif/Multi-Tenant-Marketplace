<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderRefundProcessed
{
    use Dispatchable, SerializesModels;

    public Order $order;
    public int $actorId;

    public function __construct(Order $order, int $actorId)
    {
        $this->order = $order;
        $this->actorId = $actorId;
    }
}
