<?php
namespace App\Repositories\Eloquent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

use App\Models\OfflinePayment;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;

class OfflinePaymentRepository implements OfflinePaymentRepositoryInterface
{
    public function create(array $data): OfflinePayment
    {
        return OfflinePayment::create($data);
    }

    public function delete(OfflinePayment $offline): bool
    {
        return $offline->delete();
    }

    public function all(): array
    {
        return OfflinePayment::all()->toArray();
    }

    public function find(int $id): ?OfflinePayment
    {
        return OfflinePayment::find($id);
    }

    public function update(OfflinePayment $offline, array $data): OfflinePayment
    {
        $offline->update($data);
        return $offline->refresh();
    }

    public function paginatedForTenant(int $tenantId, int $perPage = 15): LengthAwarePaginator
    {
        return OfflinePayment::where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
    public function query()
    {
        return OfflinePayment::query();
    }
}
