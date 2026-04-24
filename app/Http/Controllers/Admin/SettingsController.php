<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SettingsController extends Controller
{
    // Get all settings grouped
    public function index()
    {
        $settings = Setting::orderBy('group')
            ->orderBy('label')
            ->get()
            ->groupBy('group');

        return response()->json([
            'success' => true,
            'data'    => $settings,
        ]);
    }

    // Get settings by group
    public function getByGroup($group)
    {
        $settings = Setting::where('group', $group)
            ->orderBy('label')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $settings,
        ]);
    }

    // Update a single setting
    public function update(Request $request, $key)
    {
        $validator = Validator::make($request->all(), [
            'value' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $setting = Setting::where('key', $key)->first();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'Setting not found.',
            ], 404);
        }

        $oldValue = $setting->value;
        $setting->update(['value' => $request->value]);

        // Log activity
        ActivityLogService::log(
            $request,
            'update_setting',
            'settings',
            "Updated setting '{$setting->label}' from '{$oldValue}' to '{$request->value}'",
            'setting',
            $key
        );

        return response()->json([
            'success' => true,
            'message' => "'{$setting->label}' updated successfully.",
            'data'    => $setting->fresh(),
        ]);
    }

    // Update multiple settings at once
    public function updateBulk(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'settings'       => 'required|array',
            'settings.*.key' => 'required|string|exists:settings,key',
            'settings.*.value' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $updated = [];
        foreach ($request->settings as $item) {
            $setting = Setting::where('key', $item['key'])->first();
            if ($setting) {
                $setting->update(['value' => $item['value']]);
                $updated[] = $setting->label;
            }
        }

        // Log activity
        ActivityLogService::log(
            $request,
            'bulk_update_settings',
            'settings',
            'Updated ' . count($updated) . ' settings: ' . implode(', ', $updated),
        );

        return response()->json([
            'success' => true,
            'message' => count($updated) . ' settings updated successfully.',
            'data'    => $updated,
        ]);
    }
}