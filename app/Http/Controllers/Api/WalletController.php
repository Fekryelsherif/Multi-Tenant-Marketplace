<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    use ResolvesTenantId;
    public function __construct(protected WalletService $walletService)
    {
       // $this->middleware('auth:sanctum');
    }

  public function myWallet(Request $request)
{
    $user = $request->user();

    $this->authorize('viewAny', [WalletTransaction::class, $user]);

    $wallet = $this->walletService->getUserWallet($user);

    return response()->json([
        'message' => 'Wallet fetched successfully',
        'wallet' => $wallet
    ]);
}


      public function tenant(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->type, ['super_admin', 'tenant_admin'])) {
            abort(403);
        }
        $tenantId = $this->resolveTenantIdForStore($request);

        if (isset($tenantId['error'])) {
            abort($tenantId['status'], $tenantId['error']);
        }

      $this->authorize('viewTenantWallet', [WalletTransaction::class, $tenantId]);

      return response()->json(
        $this->walletService->tenantHistory($tenantId['tenant_id'])
    );
    }

   public function provider(Request $request)
{
    $user = $request->user();

    if (!in_array($user->type, ['super_admin', 'service_provider'])) {
        abort(403);
    }

    $this->authorize('viewProviderWallet', [WalletTransaction::class, $user]);

    return response()->json(
        $this->walletService->providerHistory($user)
    );
}

}
