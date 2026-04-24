<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    // Step 1 — Request password reset
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Find user by email or phone
        $loginField = filter_var($request->login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'phone';

        $user = User::where($loginField, $request->login)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this email or phone number.',
            ], 404);
        }

        // Generate 6-digit reset code
        $token = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Delete any existing tokens for this user
        DB::table('password_reset_tokens')
            ->where($loginField, $request->login)
            ->delete();

        // Save new token
        DB::table('password_reset_tokens')->insert([
            'email'      => $loginField === 'email' ? $request->login : null,
            'phone'      => $loginField === 'phone' ? $request->login : null,
            'token'      => Hash::make($token),
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // In production — send via SMS or Email
        // For now we return the token directly for testing
        return response()->json([
            'success' => true,
            'message' => 'A 6-digit reset code has been sent to your ' . $loginField . '.',
            // Remove this in production — only for testing
            'reset_code' => $token,
        ]);
    }

    // Step 2 — Reset password with token
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'        => 'required|string',
            'token'        => 'required|string|size:6',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Find user
        $loginField = filter_var($request->login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'phone';

        $user = User::where($loginField, $request->login)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this email or phone number.',
            ], 404);
        }

        // Find reset token
        $resetRecord = DB::table('password_reset_tokens')
            ->where($loginField, $request->login)
            ->where('is_used', false)
            ->first();

        if (!$resetRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired reset code.',
            ], 400);
        }

        // Check if expired
        if (now()->isAfter($resetRecord->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Reset code has expired. Please request a new one.',
            ], 400);
        }

        // Verify token
        if (!Hash::check($request->token, $resetRecord->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid reset code.',
            ], 400);
        }

        // Update password
        $user->update(['password' => $request->new_password]);

        // Mark token as used
        DB::table('password_reset_tokens')
            ->where('id', $resetRecord->id)
            ->update(['is_used' => true]);

        // Revoke all tokens — force re-login
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please login with your new password.',
        ]);
    }
}