<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class TwoFactorController extends Controller
{
    // Verify 2FA code after login
    public function verify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'code'    => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = User::find($request->user_id);

        // Check if code exists
        if (!$user->two_factor_code) {
            return response()->json([
                'success' => false,
                'message' => 'No 2FA code found. Please login again.',
            ], 400);
        }

        // Check if expired
        if (now()->isAfter($user->two_factor_expires_at)) {
            return response()->json([
                'success' => false,
                'message' => '2FA code has expired. Please login again.',
            ], 400);
        }

        // Verify code
        if (!Hash::check($request->code, $user->two_factor_code)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid 2FA code.',
            ], 400);
        }

        // Clear 2FA code
        $user->update([
            'two_factor_code'       => null,
            'two_factor_expires_at' => null,
            'last_login_at'         => now(),
            'last_login_ip'         => $request->ip(),
        ]);

        // Generate token
        $token       = $user->createToken('amber-plastics-token')->plainTextToken;
        $role        = $user->getRoleNames()->first();
        $profileData = null;

        if ($user->isDistributor()) {
            $profileData = $user->distributor;
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful. Welcome back ' . $user->first_name . '!',
            'data'    => [
                'token'        => $token,
                'token_type'   => 'Bearer',
                'account_type' => $user->account_type,
                'role'         => $role,
                'user'         => [
                    'id'         => $user->id,
                    'full_name'  => $user->full_name,
                    'email'      => $user->email,
                    'phone'      => $user->phone,
                    'status'     => $user->status,
                    'avatar'     => $user->avatar,
                    'last_login' => $user->last_login_at,
                ],
                'profile'      => $profileData,
            ],
        ]);
    }

    // Enable 2FA
    public function enable(Request $request)
    {
        $request->user()->update([
            'two_factor_enabled' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Two-factor authentication enabled successfully.',
        ]);
    }

    // Disable 2FA
    public function disable(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password.',
            ], 400);
        }

        $user->update([
            'two_factor_enabled' => false,
            'two_factor_code'    => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Two-factor authentication disabled successfully.',
        ]);
    }
}