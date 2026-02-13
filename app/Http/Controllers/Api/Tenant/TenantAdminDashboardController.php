<?php

namespace App\Http\Controllers\Api\Tenant;

    use App\Http\Controllers\Controller;
    use App\Services\TenantAdminDashboardService;
    use Illuminate\Http\Request;
    use App\Models\Tenant;

    class TenantAdminDashboardController extends Controller
    {
        protected TenantAdminDashboardService $service;


        public function __construct(TenantAdminDashboardService $service)
        {
           $this->service = $service;
        }


        public function index(Request $request)
        {
            $tenant_admin = auth()->user();
            if($tenant_admin->type != 'tenant_admin'){
                return response()->json([
                    'message' => 'Only tenant admins can mark offline payments as paid'
                ], 403);
           }

            $tenant = Tenant::find($tenant_admin->tenant_id);

            if (!$tenant) {
                abort(403, 'Tenant not found');
            }

            if ($tenant->domain !== $request->getHost()) {
                abort(403, 'Tenant domain mismatch');
            }

            $tenantId = $request->user()->tenant_id;
            return response()->json($this->service->getDashboardData($tenantId));
        }
    }
