<?php

namespace App\Repositories\Eloquent;

use App\Models\Invoice;
use App\Repositories\Contracts\InvoiceRepositoryInterface;

class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function create(array $data): Invoice
    {
        return Invoice::create($data);
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        $invoice->update($data);
        return $invoice->refresh();
    }

    public function find(int $id): ?Invoice
    {
        return Invoice::find($id);
    }

    public function findByNumber(string $number): ?Invoice
    {
        return Invoice::where('number', $number)->first();
    }

    public function paginate(array $filters = [], int $perPage = 15)
    {
        $query = Invoice::query()->orderByDesc('issued_at');
        if (!empty($filters['tenant_id'])) {
            $query->where('tenant_id', $filters['tenant_id']);
        }
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (!empty($filters['customer_id'])) $query->whereHas('order', fn($q) => $q->where('customer_id', $filters['customer_id']));
        if (!empty($filters['provider_id'])) $query->whereHas('order', fn($q) => $q->where('provider_id', $filters['provider_id']));
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        return $query->paginate($perPage);
    }

    public function query()
    {
        return Invoice::query();
    }

    public function findByOrder(int $orderId): ?Invoice
    {
        return Invoice::where('order_id', $orderId)->first();
    }
}
