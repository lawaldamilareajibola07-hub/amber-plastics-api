<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    // Get all conversations
    public function index(Request $request)
    {
        $distributor    = $request->user()->distributor;
        $conversations  = ChatConversation::with([
            'latestMessage',
            'assignedTo',
        ])
        ->where('distributor_id', $distributor->id)
        ->orderBy('last_message_at', 'desc')
        ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $conversations,
        ]);
    }

    // Start a new conversation
    public function start(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject'        => 'required|string|max:200',
            'message'        => 'required|string',
            'priority'       => 'nullable|in:low,normal,high,urgent',
            'reference_type' => 'nullable|string',
            'reference_id'   => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user        = $request->user();
        $distributor = $user->distributor;

        // Create conversation
        $conversation = ChatConversation::create([
            'distributor_id'         => $distributor->id,
            'subject'                => $request->subject,
            'priority'               => $request->priority ?? 'normal',
            'reference_type'         => $request->reference_type,
            'reference_id'           => $request->reference_id,
            'last_message_at'        => now(),
            'unread_count_support'   => 1,
        ]);

        // Add first message
        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $user->id,
            'message'         => $request->message,
            'sender_type'     => 'distributor',
        ]);

        // Notify support team
        NotificationService::sendToRole(
            'customer_support',
            'New Support Chat',
            "{$distributor->business_name} started a new conversation: {$request->subject}",
            'chat',
            'conversation',
            $conversation->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Conversation started. Our support team will respond shortly.',
            'data'    => $conversation->load('latestMessage'),
        ], 201);
    }

    // Get messages in a conversation
    public function messages(Request $request, $conversationId)
    {
        $distributor  = $request->user()->distributor;
        $conversation = ChatConversation::where('id', $conversationId)
            ->where('distributor_id', $distributor->id)
            ->first();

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

        // Mark support messages as read
        ChatMessage::where('conversation_id', $conversationId)
            ->where('sender_type', '!=', 'distributor')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        // Reset unread count for distributor
        $conversation->update(['unread_count_distributor' => 0]);

        return response()->json([
            'success' => true,
            'data'    => $messages,
        ]);
    }

    // Send a message
    public function sendMessage(Request $request, $conversationId)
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

        $user        = $request->user();
        $distributor = $user->distributor;

        $conversation = ChatConversation::where('id', $conversationId)
            ->where('distributor_id', $distributor->id)
            ->first();

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        if (in_array($conversation->status, ['resolved', 'closed'])) {
            return response()->json([
                'success' => false,
                'message' => 'This conversation is closed. Please start a new one.',
            ], 400);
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
            'sender_id'       => $user->id,
            'message'         => $request->message,
            'attachment'      => $attachmentPath,
            'attachment_type' => $attachmentType,
            'sender_type'     => 'distributor',
        ]);

        // Update conversation
        $conversation->update([
            'last_message_at'      => now(),
            'status'               => 'open',
            'unread_count_support' => $conversation->unread_count_support + 1,
        ]);

        // Notify assigned support agent
        if ($conversation->assigned_to) {
            NotificationService::send(
                $conversation->assigned_to,
                'New Message',
                "{$distributor->business_name} sent a message in: {$conversation->subject}",
                'chat',
                'conversation',
                $conversationId
            );
        } else {
            NotificationService::sendToRole(
                'customer_support',
                'New Message',
                "{$distributor->business_name} sent a message in: {$conversation->subject}",
                'chat'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Message sent.',
            'data'    => $chatMessage->load('sender'),
        ], 201);
    }
}