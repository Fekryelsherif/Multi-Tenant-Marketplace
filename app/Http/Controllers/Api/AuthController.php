<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Register user (customer or service_provider).
     */
   public function registerCustomer(Request $request)
{
    return $this->registerUser($request, 'customer');
}

public function registerProvider(Request $request)
{
    return $this->registerUser($request, 'service_provider');
}

protected function registerUser(Request $request, string $type)
{
    $payload = $request->validate([
        'fname' => 'required|string|max:255',
        'lname' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8|confirmed',
        'tenant_id' => 'required|integer|exists:tenants,id',
        'phone' => 'nullable|string',
    ]);

    $tenant = \App\Models\Tenant::whereKey($payload['tenant_id'])->where('is_active', true)->first();
    if (!$tenant) return response()->json(['message'=>'Tenant not found or inactive'],422);

    $user = User::create([
        'fname' => $payload['fname'],
        'lname' => $payload['lname'],
        'email' => $payload['email'],
        'password' => Hash::make($payload['password']),
        'type' => $type,
        'tenant_id' => $tenant->id,
        'phone' => $payload['phone'] ?? null,
    ]);

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'User created successfully',
        'user' => $user,
        //'token' => $token,
    ], 201);
}


    /**
     * Login.
     */
    public function login(Request $request)
    {
        $payload = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = User::where('email', $payload['email'])->first();

        if (! $user || ! Hash::check($payload['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 422);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Logout current token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    /**
     * Send password reset link (uses Laravel's Password facade).
     */
    // public function forgotPassword(Request $request)
    // {
    //     $payload = $request->validate(['email' => 'required|email']);

    //     $status = Password::sendResetLink($payload);

    //     if ($status === Password::RESET_LINK_SENT) {
    //         return response()->json(['message' => 'Password reset link sent']);
    //     }

    //     return response()->json(['message' => 'Unable to send reset link'], 500);
    // }

    /**
     * Reset password using token.
     *
     * Expected payload: email, token, password, password_confirmation
     */
    // public function resetPassword(Request $request)
    // {
    //     $payload = $request->validate([
    //         'token' => 'required',
    //         'email' => 'required|email',
    //         'password' => 'required|confirmed|min:8',
    //     ]);

    //     $status = Password::reset(
    //         $payload,
    //         function ($user, $password) use ($payload) {
    //             $user->forceFill([
    //                 'password' => Hash::make($password)
    //             ])->setRememberToken(Str::random(60));
    //             $user->save();

    //             event(new PasswordReset($user));
    //         }
    //     );

    //     if ($status === Password::PASSWORD_RESET) {
    //         return response()->json(['message' => 'Password has been reset']);
    //     }

    //     return response()->json(['message' => 'Invalid token or email'], 422);
    // }

    public function forgotPassword(Request $request)
{
    $request->validate([
        'email' => 'required|email'
    ]);

    $status = Password::sendResetLink([
        'email' => $request->email
    ]);

    if ($status !== Password::RESET_LINK_SENT) {
        return response()->json([
            'message' => 'Unable to send reset link'
        ], 400);
    }

    return response()->json([
        'message' => 'Reset password link sent to email'
    ]);
}

    public function verifyResetToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required'
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid token'], 400);
        }

        if (!Hash::check($request->token, $record->token)) {
            return response()->json(['message' => 'Invalid token'], 400);
        }

        $user = User::where('email', $request->email)->firstOrFail();

        $resetSessionToken = Str::random(64);

        $user->update([
            'reset_session_token' => hash('sha256', $resetSessionToken)
        ]);

        return response()->json([
            'reset_token' => $resetSessionToken
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|confirmed|min:8'
        ]);

        $resetToken = $request->bearerToken();

        if (!$resetToken) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = User::where('reset_session_token', hash('sha256', $resetToken))->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'reset_session_token' => null
        ]);

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return response()->json([
            'message' => 'Password reset successfully'
        ]);
    }
}