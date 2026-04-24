<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffChatMember;
use App\Models\StaffChatMessage;
use App\Models\StaffChatReaction;
use App\Models\StaffChatRoom;
use App\Models\StaffChatSticker;
use App\Models\User;
use App\Services\CloudinaryService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StaffChatController extends Controller
{
    // ── GET ALL ROOMS FOR CURRENT USER ────────────────────────

    public function getRooms(Request $request)
    {
        $userId = $request->user()->id;

        $rooms = StaffChatRoom::whereHas('members', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with([
                'latestMessage.sender',
                'members.user',
            ])
            ->where('is_active', true)
            ->orderBy('last_message_at', 'desc')
            ->get()
            ->map(function ($room) use ($userId) {
                $unread = $room->getUnreadCountForUser($userId);
                $member = $room->members->firstWhere('user_id', $userId);

                // For DM rooms get the other person's name
                $displayName   = $room->name;
                $displayAvatar = $room->avatar;
                if ($room->type === 'direct') {
                    $otherMember = $room->members->firstWhere('user_id', '!=', $userId);
                    if ($otherMember) {
                        $displayName   = $otherMember->user->full_name;
                        $displayAvatar = $otherMember->user->avatar;
                    }
                }

                // FIX: Extracted nested ternary into a readable helper block
                // to avoid the missing closing parenthesis syntax error.
                $lastMessagePreview = null;
                if ($room->latestMessage) {
                    $lm = $room->latestMessage;
                    if ($lm->is_deleted) {
                        $preview = 'This message was deleted';
                    } elseif ($lm->type === 'voice_note') {
                        $preview = '🎤 Voice note';
                    } elseif ($lm->type === 'image') {
                        $preview = '📷 Image';
                    } elseif ($lm->type === 'sticker') {
                        $preview = '🎭 Sticker';
                    } else {
                        $preview = $lm->message;
                    }

                    $lastMessagePreview = [
                        'message' => $preview,
                        'sender'  => $lm->sender?->full_name,
                        'time'    => $lm->created_at,
                        'type'    => $lm->type,
                    ];
                }

                return [
                    'id'              => $room->id,
                    'name'            => $displayName,
                    'avatar'          => $displayAvatar,
                    'type'            => $room->type,
                    'description'     => $room->description,
                    'unread_count'    => $unread,
                    'is_muted'        => $member?->is_muted ?? false,
                    'last_message'    => $lastMessagePreview,
                    'members_count'   => $room->members->count(),
                    'last_message_at' => $room->last_message_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $rooms,
        ]);
    }

    // ── CREATE DIRECT MESSAGE ROOM ────────────────────────────

    public function createDM(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $currentUserId = $request->user()->id;
        $targetUserId  = $request->user_id;

        if ($currentUserId === $targetUserId) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot start a chat with yourself.',
            ], 400);
        }

        // Check if DM room already exists between these two users
        $existingRoom = StaffChatRoom::where('type', 'direct')
            ->whereHas('members', function ($q) use ($currentUserId) {
                $q->where('user_id', $currentUserId);
            })
            ->whereHas('members', function ($q) use ($targetUserId) {
                $q->where('user_id', $targetUserId);
            })
            ->first();

        if ($existingRoom) {
            return response()->json([
                'success' => true,
                'message' => 'DM room already exists.',
                'data'    => ['room_id' => $existingRoom->id],
            ]);
        }

        // Create new DM room
        DB::beginTransaction();
        try {
            $room = StaffChatRoom::create([
                'type'       => 'direct',
                'created_by' => $currentUserId,
            ]);

            StaffChatMember::insert([
                ['room_id' => $room->id, 'user_id' => $currentUserId, 'role' => 'admin',  'created_at' => now(), 'updated_at' => now()],
                ['room_id' => $room->id, 'user_id' => $targetUserId,  'role' => 'member', 'created_at' => now(), 'updated_at' => now()],
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'DM started.',
                'data'    => ['room_id' => $room->id],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to create DM.'], 500);
        }
    }

    // ── CREATE GROUP ROOM ─────────────────────────────────────

    public function createGroup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|max:100',
            'description'  => 'nullable|string|max:255',
            'member_ids'   => 'required|array|min:1',
            'member_ids.*' => 'exists:users,id',
            'avatar'       => 'nullable|image|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $avatarUrl = null;
            if ($request->hasFile('avatar')) {
                $avatarUrl = CloudinaryService::uploadAvatar($request->file('avatar'));
            }

            $room = StaffChatRoom::create([
                'name'        => $request->name,
                'description' => $request->description,
                'avatar'      => $avatarUrl,
                'type'        => 'group',
                'created_by'  => $request->user()->id,
            ]);

            // Add creator as admin
            StaffChatMember::create([
                'room_id' => $room->id,
                'user_id' => $request->user()->id,
                'role'    => 'admin',
            ]);

            // Add other members
            foreach ($request->member_ids as $memberId) {
                if ($memberId != $request->user()->id) {
                    StaffChatMember::create([
                        'room_id' => $room->id,
                        'user_id' => $memberId,
                        'role'    => 'member',
                    ]);
                }
            }

            // System message
            StaffChatMessage::create([
                'room_id'   => $room->id,
                'sender_id' => $request->user()->id,
                'message'   => $request->user()->full_name . ' created the group "' . $request->name . '"',
                'type'      => 'system',
            ]);

            $room->update(['last_message_at' => now()]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Group created successfully.',
                'data'    => ['room_id' => $room->id, 'name' => $room->name],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to create group.'], 500);
        }
    }

    // ── GET MESSAGES ──────────────────────────────────────────

    public function getMessages(Request $request, $roomId)
    {
        $userId = $request->user()->id;
        $room   = StaffChatRoom::whereHas('members', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->find($roomId);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found.'], 404);
        }

        $messages = StaffChatMessage::with([
            'sender',
            'reactions.user',
            'replyTo.sender',
        ])
        ->where('room_id', $roomId)
        ->orderBy('created_at', 'asc')
        ->paginate(50);

        // Mark as read
        StaffChatMember::where('room_id', $roomId)
            ->where('user_id', $userId)
            ->update(['last_read_at' => now()]);

        return response()->json([
            'success' => true,
            'data'    => $messages,
        ]);
    }

    // ── SEND MESSAGE ──────────────────────────────────────────

    public function sendMessage(Request $request, $roomId)
    {
        $validator = Validator::make($request->all(), [
            'message'     => 'required_without_all:attachment,sticker_id|nullable|string',
            'type'        => 'nullable|in:text,image,file,voice_note,sticker',
            'attachment'  => 'nullable|file|max:20480',
            'sticker_id'  => 'nullable|exists:staff_chat_stickers,id',
            'reply_to_id' => 'nullable|exists:staff_chat_messages,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $userId = $request->user()->id;
        $room   = StaffChatRoom::whereHas('members', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->find($roomId);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found.'], 404);
        }

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentSize = null;
        $messageType    = $request->type ?? 'text';
        $messageContent = $request->message;

        // Handle sticker
        if ($request->sticker_id) {
            $sticker        = StaffChatSticker::find($request->sticker_id);
            $messageContent = $sticker->url;
            $messageType    = 'sticker';
        }

        // Handle file upload
        if ($request->hasFile('attachment')) {
            $file           = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentSize = $file->getSize();

            if ($messageType === 'voice_note') {
                $attachmentPath = CloudinaryService::upload($file, 'amber-plastics/staff-chat/voice-notes');
            } elseif (str_starts_with($file->getMimeType(), 'image/')) {
                $attachmentPath = CloudinaryService::uploadChatAttachment($file);
                $messageType    = 'image';
            } else {
                $attachmentPath = CloudinaryService::upload($file, 'amber-plastics/staff-chat/files');
                $messageType    = 'file';
            }
        }

        $chatMessage = StaffChatMessage::create([
            'room_id'         => $roomId,
            'sender_id'       => $userId,
            'reply_to_id'     => $request->reply_to_id,
            'message'         => $messageContent,
            'type'            => $messageType,
            'attachment'      => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_size' => $attachmentSize,
            'duration'        => $request->duration,
        ]);

        $room->update(['last_message_at' => now()]);

        // Notify other members
        $otherMembers = StaffChatMember::where('room_id', $roomId)
            ->where('user_id', '!=', $userId)
            ->where('is_muted', false)
            ->pluck('user_id');

        $sender   = $request->user();
        $roomName = $room->type === 'group' ? $room->name : $sender->full_name;
        $preview  = $messageType === 'voice_note' ? '🎤 Voice note'
            : ($messageType === 'image' ? '📷 Image'
            : ($messageType === 'sticker' ? '🎭 Sticker'
            : substr($messageContent ?? '', 0, 50)));

        foreach ($otherMembers as $memberId) {
            NotificationService::send(
                $memberId,
                $roomName,
                $preview,
                'chat',
                'staff_chat_room',
                $roomId
            );
        }

        return response()->json([
            'success' => true,
            'data'    => $chatMessage->load(['sender', 'reactions.user', 'replyTo.sender']),
        ], 201);
    }

    // ── ADD REACTION ──────────────────────────────────────────

    public function addReaction(Request $request, $messageId)
    {
        $validator = Validator::make($request->all(), [
            'emoji' => 'required|string|max:10',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $userId   = $request->user()->id;
        $existing = StaffChatReaction::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->where('emoji', $request->emoji)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['success' => true, 'message' => 'Reaction removed.']);
        }

        StaffChatReaction::create([
            'message_id' => $messageId,
            'user_id'    => $userId,
            'emoji'      => $request->emoji,
        ]);

        return response()->json(['success' => true, 'message' => 'Reaction added.']);
    }

    // ── DELETE MESSAGE ────────────────────────────────────────

    public function deleteMessage(Request $request, $messageId)
    {
        $validator = Validator::make($request->all(), [
            'for_everyone' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $userId  = $request->user()->id;
        $message = StaffChatMessage::where('id', $messageId)
            ->where('sender_id', $userId)
            ->first();

        if (!$message) {
            return response()->json(['success' => false, 'message' => 'Message not found.'], 404);
        }

        if ($request->for_everyone) {
            $message->update([
                'is_deleted'           => true,
                'deleted_for_everyone' => true,
                'message'              => null,
                'attachment'           => null,
            ]);
            return response()->json(['success' => true, 'message' => 'Message deleted for everyone.']);
        }

        $message->delete();
        return response()->json(['success' => true, 'message' => 'Message deleted.']);
    }

    // ── ADD MEMBER TO GROUP ───────────────────────────────────

    public function addMember(Request $request, $roomId)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $room = StaffChatRoom::where('type', 'group')->find($roomId);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Group not found.'], 404);
        }

        // FIX: Only admins can add members
        $requester = StaffChatMember::where('room_id', $roomId)
            ->where('user_id', $request->user()->id)
            ->where('role', 'admin')
            ->first();

        if (!$requester) {
            return response()->json(['success' => false, 'message' => 'Only admins can add members.'], 403);
        }

        $existing = StaffChatMember::where('room_id', $roomId)
            ->where('user_id', $request->user_id)
            ->first();

        if ($existing) {
            return response()->json(['success' => false, 'message' => 'User is already a member.'], 400);
        }

        StaffChatMember::create([
            'room_id' => $roomId,
            'user_id' => $request->user_id,
            'role'    => 'member',
        ]);

        // FIX: Use findOrFail to avoid null crash on $newUser->full_name
        $newUser = User::findOrFail($request->user_id);

        StaffChatMessage::create([
            'room_id'   => $roomId,
            'sender_id' => $request->user()->id,
            'message'   => $request->user()->full_name . ' added ' . $newUser->full_name,
            'type'      => 'system',
        ]);

        $room->update(['last_message_at' => now()]);

        return response()->json(['success' => true, 'message' => $newUser->full_name . ' added to group.']);
    }

    // ── LEAVE GROUP ───────────────────────────────────────────

    public function leaveGroup(Request $request, $roomId)
    {
        $userId = $request->user()->id;
        $member = StaffChatMember::where('room_id', $roomId)
            ->where('user_id', $userId)
            ->first();

        if (!$member) {
            return response()->json(['success' => false, 'message' => 'You are not in this group.'], 400);
        }

        // FIX: Prevent the last admin from leaving without transferring ownership
        if ($member->role === 'admin') {
            $otherAdmins = StaffChatMember::where('room_id', $roomId)
                ->where('user_id', '!=', $userId)
                ->where('role', 'admin')
                ->count();

            if ($otherAdmins === 0) {
                // Promote the next available member to admin before leaving
                $nextMember = StaffChatMember::where('room_id', $roomId)
                    ->where('user_id', '!=', $userId)
                    ->first();

                if ($nextMember) {
                    $nextMember->update(['role' => 'admin']);
                }
                // If no other members exist, the group will simply have no admin
                // (or you could choose to deactivate the room here)
            }
        }

        StaffChatMessage::create([
            'room_id'   => $roomId,
            'sender_id' => $userId,
            'message'   => $request->user()->full_name . ' left the group',
            'type'      => 'system',
        ]);

        $member->delete();

        return response()->json(['success' => true, 'message' => 'You have left the group.']);
    }

    // ── GET ALL STAFF (for starting DMs) ──────────────────────

    public function getStaffList(Request $request)
    {
        $staff = User::where('id', '!=', $request->user()->id)
            ->where('account_type', '!=', 'distributor')
            ->where('status', 'active')
            ->select('id', 'first_name', 'last_name', 'email', 'avatar', 'last_seen_at')
            ->get()
            ->map(function ($user) {
                $isOnline = $user->last_seen_at && $user->last_seen_at->diffInMinutes(now()) < 5;
                return [
                    'id'        => $user->id,
                    'full_name' => $user->full_name,
                    'email'     => $user->email,
                    'avatar'    => $user->avatar,
                    'is_online' => $isOnline,
                    'last_seen' => $user->last_seen_at,
                ];
            });

        return response()->json(['success' => true, 'data' => $staff]);
    }

    // ── GET STICKERS ──────────────────────────────────────────

    public function getStickers()
    {
        $stickers = StaffChatSticker::where('is_active', true)
            ->get()
            ->groupBy('pack_name');

        return response()->json(['success' => true, 'data' => $stickers]);
    }

    // ── MUTE / UNMUTE ROOM ────────────────────────────────────

    public function toggleMute(Request $request, $roomId)
    {
        $member = StaffChatMember::where('room_id', $roomId)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Not a member.'], 404);
        }

        $member->update(['is_muted' => !$member->is_muted]);

        // FIX: Refresh model to get the updated value from DB, not stale in-memory state
        $member->refresh();

        return response()->json([
            'success'  => true,
            'is_muted' => $member->is_muted,
            'message'  => $member->is_muted ? 'Room muted.' : 'Room unmuted.',
        ]);
    }

    // ── UPDATE LAST SEEN ──────────────────────────────────────

    public function updateLastSeen(Request $request)
    {
        $request->user()->update(['last_seen_at' => now()]);
        return response()->json(['success' => true]);
    }
}