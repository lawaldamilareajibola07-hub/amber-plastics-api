<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\SMSService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DisputeController extends Controller
{
    // Get all disputes
    public function index(Request $request)
    {
        $query = Dispute::with([
            'order',
            'user.distributor',
            'assignedTo',
        ])->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        $disputes = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $disputes,
        ]);
    }

    // Get single dispute
    public function show($reference)
    {
        $dispute = Dispute::with([
            'order.items.product',
            'user.distributor',
            'assignedTo',
        ])->where('reference', $reference)->first();

        if (!$dispute) {
            return response()->json([
                'success' => false,
                'message' => 'Dispute not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $dispute,
        ]);
    }

    // Update dispute status
    public function updateStatus(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'status'      => 'required|in:under_review,resolved,rejected,closed',
            'admin_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $dispute = Dispute::where('reference', $reference)->first();

        if (!$dispute) {
            return response()->json([
                'success' => false,
                'message' => 'Dispute not found.',
            ], 404);
        }

        $dispute->update([
            'status'      => $request->status,
            'admin_notes' => $request->admin_notes,
        ]);

        // Notify distributor
        NotificationService::send(
            $dispute->user_id,
            'Dispute Update',
            "Your dispute {$dispute->reference} has been updated to: " . ucfirst($request->status) . ".",
            'dispute',
            'dispute',
            $dispute->reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute status updated to ' . $request->status,
        ]);
    }

    // Resolve dispute
    public function resolve(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'resolution_type'  => 'required|in:replacement,refund,credit_note,partial_refund,no_action',
            'resolution_notes' => 'required|string',
            'refund_amount'    => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $dispute = Dispute::with('user.distributor')->where('reference', $reference)->first();

        if (!$dispute) {
            return response()->json([
                'success' => false,
                'message' => 'Dispute not found.',
            ], 404);
        }

        $dispute->update([
            'status'            => 'resolved',
            'resolution_type'   => $request->resolution_type,
            'resolution_notes'  => $request->resolution_notes,
            'refund_amount'     => $request->refund_amount,
            'resolved_at'       => now(),
        ]);

        // Process refund to wallet if applicable
        if (in_array($request->resolution_type, ['refund', 'partial_refund', 'credit_note'])
            && $request->refund_amount > 0) {
            $distributor = $dispute->user->distributor;

            WalletService::credit(
                $distributor,
                $request->refund_amount,
                "Dispute resolution credit — {$dispute->reference}",
                'dispute',
                $dispute->reference
            );

            // Notify about wallet credit
            NotificationService::send(
                $dispute->user_id,
                'Dispute Resolved — Wallet Credited',
                "Your dispute {$dispute->reference} has been resolved. ₦" . number_format($request->refund_amount, 2) . " has been credited to your wallet.",
                'dispute',
                'dispute',
                $dispute->reference,
                true,
                'dispute_resolved',
                [
                    'reference'     => $dispute->reference,
                    'resolution'    => $request->resolution_type,
                    'refund_amount' => $request->refund_amount,
                ]
            );

            SMSService::send(
                $dispute->user->phone,
                "Amber Plastics: Your dispute {$dispute->reference} has been resolved. ₦" . number_format($request->refund_amount, 2) . " credited to your wallet."
            );
        } else {
            NotificationService::send(
                $dispute->user_id,
                'Dispute Resolved',
                "Your dispute {$dispute->reference} has been resolved. Resolution: " . ucfirst(str_replace('_', ' ', $request->resolution_type)) . ". " . $request->resolution_notes,
                'dispute',
                'dispute',
                $dispute->reference,
                true,
                'dispute_resolved',
                ['reference' => $dispute->reference, 'resolution' => $request->resolution_type]
            );
        }

        // Log activity
        ActivityLogService::log(
            $request,
            'resolve_dispute',
            'dispute',
            "Resolved dispute {$dispute->reference} with resolution: {$request->resolution_type}",
            'dispute',
            $dispute->reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute resolved successfully.',
            'data'    => $dispute->fresh(),
        ]);
    }

    // Assign dispute
    public function assign(Request $request, $reference)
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

        $dispute = Dispute::where('reference', $reference)->first();

        if (!$dispute) {
            return response()->json([
                'success' => false,
                'message' => 'Dispute not found.',
            ], 404);
        }

        $dispute->update([
            'assigned_to' => $request->assigned_to,
            'status'      => 'under_review',
        ]);

        NotificationService::send(
            $request->assigned_to,
            'Dispute Assigned',
            "Dispute {$dispute->reference} has been assigned to you for review.",
            'dispute',
            'dispute',
            $dispute->reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute assigned successfully.',
        ]);
    }

    // Dispute stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total'        => Dispute::count(),
                'pending'      => Dispute::where('status', 'pending')->count(),
                'under_review' => Dispute::where('status', 'under_review')->count(),
                'resolved'     => Dispute::where('status', 'resolved')->count(),
                'rejected'     => Dispute::where('status', 'rejected')->count(),
                'total_refunded' => Dispute::where('status', 'resolved')
                    ->whereNotNull('refund_amount')
                    ->sum('refund_amount'),
            ],
        ]);
    }
}