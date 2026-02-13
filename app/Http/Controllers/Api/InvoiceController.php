<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    protected InvoiceService $service;
    protected InvoiceRepositoryInterface $repo;

    public function __construct(InvoiceService $service, InvoiceRepositoryInterface $repo)
    {
        $this->service = $service;
        $this->repo = $repo;
        $this->middleware('auth:sanctum');
    }

  public function index(Request $request)
{
    $this->authorize('viewAny', Invoice::class);
    if($request->user()->type === 'tenant_admin'){

        $tenant = Tenant::find($request->user()->tenant_id);

        if (!$tenant) {
            abort(403, 'Tenant not found');
        }

        if ($tenant->domain !== $request->getHost()) {
            abort(403, 'Tenant domain mismatch');
        }

    }
    return $this->service->getInvoicesForUser($request->user(), $request->all());
}

public function show(Request $request, $id)
{
    $invoice = $this->repo->find($id);
    if (!$invoice) abort(404);

    $this->authorize('view', $invoice);

    return $invoice;
}

}
