<?php

namespace App\Traits;

use App\Models\Tenant;
use Illuminate\Http\Request;

trait TenantDomainConfirmationTrait
{
    
    public function tenantDomainConfirmation(Request $request)
    {
        $auth = $request->user();

        if ($auth->type === 'tenant_admin') {

            $tenant = Tenant::find($auth->tenant_id);

            if (!$tenant) {
                abort(403, 'Tenant not found');
            }

            if ($tenant->domain !== $request->getHost()) {
                abort(403, 'Tenant domain mismatch');
            }

            return (int)$tenant->id;
        }

        return (int) $auth->tenant_id;
    }
}
