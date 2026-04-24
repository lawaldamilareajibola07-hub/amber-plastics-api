<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        // Step 1 — Validate input
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Step 2 — Find the user by email or phone
        $loginField = filter_var($request->login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'phone';

        $user = User::where($loginField, $request->login)->first();

        // Step 3 — Check if user exists
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this email or phone number.',
            ], 404);
        }

        // Step 4 — Check if account is locked
        if ($user->isLocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been temporarily locked due to multiple failed login attempts. Please try again later.',
            ], 423);
        }

        // Step 5 — Check password
        if (!Auth::attempt([$loginField => $request->login, 'password' => $request->password])) {
            // Increment login attempts
            $user->increment('login_attempts');

            // Lock account after 5 failed attempts
            if ($user->login_attempts >= 5) {
                $user->update([
                    'locked_until' => now()->addMinutes(30),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Too many failed attempts. Your account has been locked for 30 minutes.',
                ], 423);
            }

            $remaining = 5 - $user->login_attempts;

            return response()->json([
                'success' => false,
                'message' => "Incorrect password. {$remaining} attempts remaining.",
            ], 401);
        }

        // Step 6 — Check if account is active
        if (!$user->isActive()) {
            Auth::logout();

            $message = match($user->status) {
                'pending'   => 'Your account is still pending approval. We will notify you once approved.',
                'suspended' => 'Your account has been suspended. Please contact support.',
                default     => 'Your account is not active.',
            };

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        // Step 7 — Reset login attempts on success
        $user->update([
            'login_attempts' => 0,
            'locked_until'   => null,
            'last_login_at'  => now(),
            'last_login_ip'  => $request->ip(),
        ]);

        // Step 8 — Check if 2FA is enabled
        if ($user->two_factor_enabled) {
            // Generate 6-digit 2FA code
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->update([
                'two_factor_code'       => Hash::make($code),
                'two_factor_expires_at' => now()->addMinutes(10),
            ]);

            // In production — send via SMS or Email
            // For now return code directly for testing
            return response()->json([
                'success'         => true,
                'message'         => '2FA code sent. Please verify to complete login.',
                'requires_2fa'    => true,
                'user_id'         => $user->id,
                // Remove in production
                'two_factor_code' => $code,
            ]);
        }

        // Step 9 — Generate API token (no 2FA)
        $token = $user->createToken('amber-plastics-token')->plainTextToken;

        // Step 10 — Get user role
        $role = $user->getRoleNames()->first();

        // Step 11 — Get distributor profile if applicable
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
              'user' => [
    'id'         => $user->id,
    'full_name'  => $user->full_name,
    'email'      => $user->email,
    'phone'      => $user->phone,
    'status'     => $user->status,
    'avatar'     => $user->avatar,
    'last_login' => $user->last_login_at,
    'theme'      => $user->theme,
    'language'   => $user->preferred_language,
],
                'profile'      => $profileData,
            ],
        ]);
    }
}
