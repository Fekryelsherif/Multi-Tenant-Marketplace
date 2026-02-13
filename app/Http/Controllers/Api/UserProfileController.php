<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\UserProfileService;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    public function __construct(
        protected UserProfileService $service
    ) {
        $this->middleware('auth:sanctum');
    }

    public function show(Request $request)
    {
        $this->mismatchProfile($request);
        return response()->json([
            'profile' => $this->service->getProfile($request->user()->id)
        ]);
    }

    public function update(Request $request)
    {
         $this->mismatchProfile($request);

        $profile = $this->service->updateProfile(
            $request->user()->id,
            $request->only(['fname', 'lname', 'email', 'phone', 'password'])
        );

        return response()->json([
            'message' => 'Profile updated successfully',
            'profile' => $profile
        ]);
    }

    public function delete(Request $request)
    {
         $this->mismatchProfile($request);
        $this->service->deleteProfile($request->user()->id);

        return response()->json([
            'message' => 'Profile deleted successfully'
        ]);
    }

    public function mismatchProfile(Request $request){
        if($request->user()->type != 'tenant_admin'){
            return response()->json([
                'message' => 'Only tenant admins can mark offline payments as paid'
            ], 403);
        }

            $tenant = Tenant::find($request->user()->tenant_id);

            if (!$tenant) {
                abort(403, 'Tenant not found');
            }

            if ($tenant->domain !== $request->getHost()) {
                abort(403, 'Tenant domain mismatch');
            }
    }
}