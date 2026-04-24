<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogService
{
    public static function log(
        Request $request,
        string $action,
        string $module,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $user = $request->user();

        ActivityLog::create([
            'user_id'        => $user?->id,
            'user_name'      => $user?->full_name,
            'user_role'      => $user?->getRoleNames()->first(),
            'action'         => $action,
            'module'         => $module,
            'description'    => $description,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'old_values'     => $oldValues,
            'new_values'     => $newValues,
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
        ]);
    }
}