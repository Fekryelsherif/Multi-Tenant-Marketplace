<?php

namespace App\Repositories\Eloquent;

use App\Models\TenantSubscription;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TenantSubscriptionRepository implements TenantSubscriptionRepositoryInterface
{
     public function index()
    {
        return TenantSubscription::all();
    }


    public function create(array $data): TenantSubscription
    {
        return TenantSubscription::create($data);
    }

    public function find(int $id): ?TenantSubscription
    {
        return TenantSubscription::find($id);
    }

    public function getAllExpiringSoon(int $daysBefore): Collection
    {
        $targetDate = Carbon::today()->addDays($daysBefore);
        return TenantSubscription::where('status', 'active')
            ->whereDate('end_date', '=', $targetDate)
            ->whereNull('reminder_sent_at')
            ->get();
    }

    public function getAllExpiredWithGrace(): Collection
    {
        $today = Carbon::today();
        return TenantSubscription::where('status', 'active')
            ->whereDate('end_date', '<', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('grace_end_date')
                      ->orWhereDate('grace_end_date', '>=', $today);
            })
            ->get();
    }


    public function update(TenantSubscription $subscription, array $data): TenantSubscription
    {
        $subscription->update($data);
        return $subscription;
    }

    public function delete(TenantSubscription $subscription): void
    {
        $subscription->delete();
    }


}
