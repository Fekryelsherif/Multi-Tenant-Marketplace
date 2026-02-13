<?php

namespace App\Repositories\Contracts;

use App\Models\Invoice;


interface InvoiceRepositoryInterface
{
    public function create(array $data): Invoice;
    public function update(Invoice $invoice, array $data): Invoice;
    public function find(int $id): ?Invoice;
    public function findByNumber(string $number): ?Invoice;
    public function paginate(array $filters = [], int $perPage = 15);
    public function query();
    public function findByOrder(int $orderId): ?Invoice;

}
