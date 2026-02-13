<?php
namespace App\Repositories\Contracts;

use App\Models\OfflinePayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OfflinePaymentRepositoryInterface
{
    public function create(array $data): OfflinePayment;
    public function find(int $id): ?OfflinePayment;
    public function delete(OfflinePayment $offline);
    public function all();
    public function update(OfflinePayment $offline, array $data): OfflinePayment;
    public function paginatedForTenant(int $tenantId, int $perPage = 15): LengthAwarePaginator;
    public function query();
}