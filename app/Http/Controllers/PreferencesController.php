<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PreferencesController extends Controller
{
    // Get user preferences
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => [
                'theme'              => $user->theme,
                'preferred_language' => $user->preferred_language,
                'preferences'        => $user->preferences ?? [
                    'notifications' => [
                        'email'    => true,
                        'sms'      => true,
                        'whatsapp' => true,
                        'in_app'   => true,
                        'push'     => true,
                    ],
                    'display' => [
                        'compact_view'    => false,
                        'show_prices'     => true,
                        'currency_format' => 'NGN',
                    ],
                ],
            ],
        ]);
    }

    // Update theme
    public function updateTheme(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'theme' => 'required|in:light,dark,system',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid theme. Choose light, dark, or system.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $request->user()->update(['theme' => $request->theme]);

        return response()->json([
            'success' => true,
            'message' => 'Theme updated to ' . $request->theme . '.',
            'data'    => ['theme' => $request->theme],
        ]);
    }

    // Update all preferences
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'theme'              => 'nullable|in:light,dark,system',
            'preferred_language' => 'nullable|in:en,ha,yo,ig',
            'preferences'        => 'nullable|array',
            'preferences.notifications'          => 'nullable|array',
            'preferences.notifications.email'    => 'nullable|boolean',
            'preferences.notifications.sms'      => 'nullable|boolean',
            'preferences.notifications.whatsapp' => 'nullable|boolean',
            'preferences.notifications.in_app'   => 'nullable|boolean',
            'preferences.notifications.push'     => 'nullable|boolean',
            'preferences.display'                => 'nullable|array',
            'preferences.display.compact_view'   => 'nullable|boolean',
            'preferences.display.show_prices'    => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user       = $request->user();
        $updateData = [];

        if ($request->has('theme')) {
            $updateData['theme'] = $request->theme;
        }

        if ($request->has('preferred_language')) {
            $updateData['preferred_language'] = $request->preferred_language;
        }

        if ($request->has('preferences')) {
            // Merge with existing preferences
            $existing = $user->preferences ?? [];
            $updateData['preferences'] = array_merge_recursive(
                $existing,
                $request->preferences
            );
        }

        $user->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Preferences updated successfully.',
            'data'    => [
                'theme'              => $user->fresh()->theme,
                'preferred_language' => $user->fresh()->preferred_language,
                'preferences'        => $user->fresh()->preferences,
            ],
        ]);
    }
}