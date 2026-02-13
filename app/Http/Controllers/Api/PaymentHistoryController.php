<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\PaymentHistoryService;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\Request;

class PaymentHistoryController extends Controller
{
    use ResolvesTenantId;
    public function __construct(protected PaymentHistoryService $paymentHistoryService) {}

 public function index(Request $request)
{
    $user = $request->user();

    if (!in_array($user->type, ['tenant_admin', 'super_admin'])) {
        abort(403);
    }

    $tenantInfo = $this->resolveTenantIdForStore($request);

    if (isset($tenantInfo['error'])) {
        abort($tenantInfo['status'], $tenantInfo['error']);
    }

    $tenantId = $tenantInfo['tenant_id'];

    $this->authorize('viewTenantPayments', [Payment::class, $tenantId]);

    if ($user->type === 'tenant_admin') {

        $tenant = Tenant::find($user->tenant_id);

        if (!$tenant) {
            abort(403, 'Tenant not found');
        }

        if ($tenant->domain !== $request->getHost()) {
            abort(403, 'Tenant domain mismatch');
        }
    }

    $type = $request->query('type');

    return response()->json(
        $this->paymentHistoryService->history($tenantId, $type)
    );
}

public function methods(Request $request)
{
    $methods = [
        [
            "code" => "card",
            "label" => "Credit / Debit Card",
            "stripe" => true
        ],
        [
            "code" => "apple_pay",
            "label" => "Apple Pay",
            "stripe" => true
        ],
        [
            "code" => "mada",
            "label" => "Mada",
            "stripe" => true
        ],
        [
            "code" => "cash_on_delivery",
            "label" => "Cash on Delivery",
            "stripe" => false
        ]
    ];

    return response()->json([
        'payment_methods' => $methods
    ]);
}

}
