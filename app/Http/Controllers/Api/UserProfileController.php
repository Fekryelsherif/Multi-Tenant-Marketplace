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
        return response()->json([
            'profile' => $this->service->getProfile($request->user()->id)
        ]);
    }

    public function update(Request $request)
    {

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
        $this->service->deleteProfile($request->user()->id);

        return response()->json([
            'message' => 'Profile deleted successfully'
        ]);
    }
}