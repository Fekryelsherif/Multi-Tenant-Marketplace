<?php

namespace App\Services;

use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Models\Invoice;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Jobs\GenerateInvoicePdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    protected InvoiceRepositoryInterface $repo;

    public function __construct(InvoiceRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function createInvoiceForOrder(array $payload): Invoice
    {
        $number = $this->generateNumber();
        $data = [
            'tenant_id' => $payload['tenant_id'],
            'order_id' => $payload['order_id'],
            'type' => 'order',
            'number' => $number,
            'amount' => $payload['amount'],
            'currency' => $payload['currency'] ?? 'EGP',
            'metadata' => $payload['metadata'] ?? null,
            'status' => 'active',
            'created_by' => $payload['created_by'] ?? null,
            'issued_at' => Carbon::now(),
        ];
        $invoice = $this->repo->create($data);
        $path = $this->enqueueInvoicePdf($invoice);
        $this->repo->update($invoice, ['pdf_path' => $path]);
        return $invoice->refresh();
    }

    public function createInvoiceForSubscription(array $payload): Invoice
    {
        $number = $this->generateNumber();
        $data = [
            'tenant_id' => $payload['tenant_id'],
            'subscription_id' => $payload['subscription_id'],
            'type' => $payload['type'] ?? 'subscription',
            'number' => $number,
            'amount' => $payload['amount'],
            'currency' => $payload['currency'] ?? 'EGP',
            'metadata' => $payload['metadata'] ?? null,
            'status' => 'active',
            'created_by' => $payload['created_by'] ?? null,
            'issued_at' => Carbon::now(),
        ];
        $invoice = $this->repo->create($data);
        $path = $this->enqueueInvoicePdf($invoice);
        $this->repo->update($invoice, ['pdf_path' => $path]);
        return $invoice->refresh();
    }

    protected function generateNumber(): string
    {
        return 'INV-' . strtoupper(Str::random(8)) . '-' . now()->format('YmdHis');
    }

    protected function enqueueInvoicePdf(Invoice $invoice): string
    {
        $tenant = $invoice->tenant_id;
        $dir = "invoices/{$tenant}";
        $filename = "{$invoice->id}.pdf";
        $path = "{$dir}/{$filename}";
        GenerateInvoicePdf::dispatch($invoice->id);
        return $path;
    }

    public function deactivateInvoice(Invoice $invoice): Invoice
    {
        return $this->repo->update($invoice, ['status' => 'inactive']);
    }

    public function getInvoicesForTenant(int $tenantId, array $filters = [])
    {
        $filters['tenant_id'] = $tenantId;
        return $this->repo->paginate($filters, $filters['per_page'] ?? 15);
    }

    public function getInvoicesForUser($user, array $filters = [])
{
    if ($user->type === 'super_admin') {
        return $this->repo->paginate([
            'tenant_id' => $filters['tenant_id'] ?? $user->tenant_id
        ]);
    }

    if ($user->type === 'tenant_admin') {
        return $this->repo->paginate([
            'tenant_id' => $user->tenant_id
        ]);
    }

    if ($user->type === 'customer') {
        return $this->repo->paginate([
            'tenant_id' => $user->tenant_id,
            'customer_id' => $user->id,
            'type' => 'order'
        ]);
    }

    if ($user->type === 'service_provider') {
        return $this->repo->paginate([
            'tenant_id' => $user->tenant_id,
            'provider_id' => $user->id,
            'type' => 'order'
        ]);
    }

    abort(403);
}

}