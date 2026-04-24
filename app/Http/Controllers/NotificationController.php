<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    // Get all notifications for logged in user
    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $unreadCount = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $notifications,
        ]);
    }

    // Mark single notification as read
    public function markRead(Request $request, $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    // Mark all as read
    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    // Delete a notification
    public function destroy(Request $request, $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ]);
    }

    // Clear all notifications
    public function clearAll(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'All notifications cleared.',
        ]);
    }

    // Admin broadcast to all distributors
    public function broadcast(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'   => 'required|string|max:100',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        NotificationService::sendToAllDistributors(
            $request->title,
            $request->message,
            'broadcast'
        );

        return response()->json([
            'success' => true,
            'message' => 'Announcement sent to all active distributors.',
        ]);
    }

    // Get pending popup notifications
    public function pendingPopups(Request $request)
    {
        $popups = Notification::where('user_id', $request->user()->id)
            ->where('is_popup', true)
            ->where('popup_shown', false)
            ->orderBy('created_at', 'desc')
            ->get();

        // Mark them as shown
        Notification::where('user_id', $request->user()->id)
            ->where('is_popup', true)
            ->where('popup_shown', false)
            ->update(['popup_shown' => true]);

        return response()->json([
            'success' => true,
            'count'   => $popups->count(),
            'data'    => $popups,
        ]);
    }
}