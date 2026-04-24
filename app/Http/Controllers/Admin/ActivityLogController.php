<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    // Get all activity logs
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')
            ->orderBy('created_at', 'desc');

        // Filter by user
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by module
        if ($request->module) {
            $query->where('module', $request->module);
        }

        // Filter by action
        if ($request->action) {
            $query->where('action', $request->action);
        }

        // Filter by date
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                  ->orWhere('user_name', 'like', '%' . $request->search . '%')
                  ->orWhere('module', 'like', '%' . $request->search . '%');
            });
        }

        $logs = $query->paginate(50);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    // Get logs for a specific user
    public function userLogs($userId)
    {
        $logs = ActivityLog::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    // Get logs for a specific module
    public function moduleLogs($module)
    {
        $logs = ActivityLog::where('module', $module)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    // Clear old logs (older than 90 days)
    public function clearOld()
    {
        $count = ActivityLog::where('created_at', '<', now()->subDays(90))->delete();

        return response()->json([
            'success' => true,
            'message' => $count . ' old activity logs cleared.',
        ]);
    }
}