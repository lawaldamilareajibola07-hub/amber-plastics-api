<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    // Get all conversations (support view)
    public function index(Request $request)
    {
        $query = ChatConversation::with([
            'distributor.user',
            'assignedTo',
            'latestMessage',
        ])->orderBy('last_message_at', 'desc');

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        // Filter by assigned to me
        if ($request->assigned_to_me) {
            $query->where('assigned_to', $request->user()->id);
        }

        // Filter unassigned
        if ($request->unassigned) {
            $query->whereNull('assigned_to');
        }

        $conversations = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $conversations,
        ]);
    }

    // Get messages in a conversation
    public function messages($conversationId)
    {
        $conversation = ChatConversation::with([
            'distributor.user',
            'assignedTo',
        ])->find($conversationId);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $messages = ChatMessage::with('sender')
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at', 'asc')
            ->paginate(50);

        // Mark distributor messages as read
        ChatMessage::where('conversation_id', $conversationId)
            ->where('sender_type', 'distributor')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $conversation->update(['unread_count_support' => 0]);

        return response()->json([
            'success' => true,
            'conversation' => $conversation,
            'data'    => $messages,
        ]);
    }

    // Reply to a conversation
    public function reply(Request $request, $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'message'    => 'required_without:attachment|nullable|string',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $conversation = ChatConversation::find($conversationId);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        // Handle attachment
        $attachmentPath = null;
        $attachmentType = null;
        if ($request->hasFile('attachment')) {
            $file           = $request->file('attachment');
            $attachmentPath = $file->store('chat/attachments', 'public');
            $attachmentType = $file->getMimeType();
        }

        // Create message
        $chatMessage = ChatMessage::create([
            'conversation_id' => $conversationId,
            'sender_id'       => $request->user()->id,
            'message'         => $request->message,
            'attachment'      => $attachmentPath,
            'attachment_type' => $attachmentType,
            'sender_type'     => 'support',
        ]);

        // Update conversation
        $conversation->update([
            'last_message_at'           => now(),
            'assigned_to'               => $request->user()->id,
            'unread_count_distributor'  => $conversation->unread_count_distributor + 1,
        ]);

        // Notify distributor
        NotificationService::send(
            $conversation->distributor->user_id,
            'Support Reply',
            "Support has replied to your conversation: {$conversation->subject}",
            'chat',
            'conversation',
            $conversationId,
            true,
            'chat_reply',
            ['conversation_id' => $conversationId, 'subject' => $conversation->subject]
        );

        return response()->json([
            'success' => true,
            'message' => 'Reply sent.',
            'data'    => $chatMessage->load('sender'),
        ], 201);
    }

    // Assign conversation to a staff member
    public function assign(Request $request, $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'assigned_to' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $conversation = ChatConversation::find($conversationId);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $conversation->update(['assigned_to' => $request->assigned_to]);

        // Notify assigned staff
        NotificationService::send(
            $request->assigned_to,
            'Conversation Assigned',
            "A support conversation has been assigned to you: {$conversation->subject}",
            'chat',
            'conversation',
            $conversationId
        );

        // Add system message
        ChatMessage::create([
            'conversation_id' => $conversationId,
            'sender_id'       => $request->user()->id,
            'message'         => "Conversation assigned to " . \App\Models\User::find($request->assigned_to)->full_name,
            'sender_type'     => 'system',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Conversation assigned successfully.',
        ]);
    }

    // Update conversation status
    public function updateStatus(Request $request, $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:open,pending,resolved,closed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $conversation = ChatConversation::find($conversationId);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $conversation->update(['status' => $request->status]);

        // Notify distributor if resolved
        if ($request->status === 'resolved') {
            NotificationService::send(
                $conversation->distributor->user_id,
                'Support Ticket Resolved',
                "Your support conversation '{$conversation->subject}' has been marked as resolved. If you need further help please start a new conversation.",
                'chat'
            );

            // Add system message
            ChatMessage::create([
                'conversation_id' => $conversationId,
                'sender_id'       => $request->user()->id,
                'message'         => 'This conversation has been marked as resolved.',
                'sender_type'     => 'system',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Conversation marked as {$request->status}.",
        ]);
    }

    // Escalate to Sales Manager
    public function escalate(Request $request, $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $conversation = ChatConversation::with('distributor')->find($conversationId);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $conversation->update(['priority' => 'urgent']);

        // Notify sales managers
        NotificationService::sendToRole(
            'sales_manager',
            'Escalated Support Chat',
            "A support conversation has been escalated for {$conversation->distributor->business_name}. Subject: {$conversation->subject}. Reason: {$request->reason}",
            'chat',
            'conversation',
            $conversationId
        );

        // Add system message
        ChatMessage::create([
            'conversation_id' => $conversationId,
            'sender_id'       => $request->user()->id,
            'message'         => "Conversation escalated to Sales Manager. Reason: {$request->reason}",
            'sender_type'     => 'system',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Conversation escalated to Sales Manager successfully.',
        ]);
    }

    // Chat stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total'         => ChatConversation::count(),
                'open'          => ChatConversation::where('status', 'open')->count(),
                'pending'       => ChatConversation::where('status', 'pending')->count(),
                'resolved'      => ChatConversation::where('status', 'resolved')->count(),
                'unassigned'    => ChatConversation::whereNull('assigned_to')->count(),
                'urgent'        => ChatConversation::where('priority', 'urgent')->count(),
            ],
        ]);
    }
}