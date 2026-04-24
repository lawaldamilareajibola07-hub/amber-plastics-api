<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DistributorController extends Controller
{
    // Get all distributors
    public function index(Request $request)
    {
        $query = Distributor::with('user')
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->status) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        // Filter by tier
        if ($request->tier) {
            $query->where('tier', $request->tier);
        }

        // Filter by state
        if ($request->state) {
            $query->where('state', $request->state);
        }

        // Search by business name or distributor ID
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('business_name', 'like', '%' . $request->search . '%')
                  ->orWhere('distributor_id', 'like', '%' . $request->search . '%')
                  ->orWhere('cac_number', 'like', '%' . $request->search . '%');
            });
        }

        $distributors = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $distributors,
        ]);
    }

    // Get single distributor
    public function show($id)
    {
        $distributor = Distributor::with('user', 'approvedBy', 'accountManager')
            ->find($id);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $distributor,
        ]);
    }

    // Approve distributor
    public function approve(Request $request, $id)
    {
        $distributor = Distributor::with('user')->find($id);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        // Check if already approved
        if ($distributor->user->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'This distributor is already approved.',
            ], 400);
        }

        // Approve the distributor
        $distributor->user->update([
            'status' => 'active',
        ]);

        $distributor->update([
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        // Log the activity
        ActivityLogService::log(
            $request,
            'approve',
            'distributor',
            "Approved distributor {$distributor->business_name} ({$distributor->distributor_id})",
            'distributor',
            $distributor->distributor_id
        );

        // Send notification (non-critical — approval is saved even if this fails)
        try {
            NotificationService::distributorApproved($distributor->user->id);
        } catch (\Exception $e) {
            Log::error('Distributor approved notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Distributor approved successfully. They can now login and place orders.',
            'data'    => [
                'distributor_id' => $distributor->distributor_id,
                'business_name'  => $distributor->business_name,
                'approved_by'    => $request->user()->full_name,
                'approved_at'    => $distributor->approved_at,
            ],
        ]);
    }

    // Reject distributor
    public function reject(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a reason for rejection.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $distributor = Distributor::with('user')->find($id);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        // Reject the distributor
        $distributor->user->update([
            'status' => 'suspended',
        ]);

        $distributor->update([
            'rejection_reason' => $request->reason,
        ]);

        // Log the activity
        ActivityLogService::log(
            $request,
            'reject',
            'distributor',
            "Rejected distributor {$distributor->business_name}. Reason: {$request->reason}",
            'distributor',
            $distributor->distributor_id
        );

        // Send notification (non-critical — rejection is saved even if this fails)
        try {
            NotificationService::distributorRejected($distributor->user->id, $request->reason);
        } catch (\Exception $e) {
            Log::error('Distributor rejected notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Distributor rejected successfully.',
            'data'    => [
                'distributor_id' => $distributor->distributor_id,
                'business_name'  => $distributor->business_name,
                'reason'         => $request->reason,
            ],
        ]);
    }

    // Suspend distributor
    public function suspend(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a reason for suspension.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $distributor = Distributor::with('user')->find($id);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        $distributor->user->update([
            'status' => 'suspended',
        ]);

        $distributor->update([
            'notes' => 'Suspended: ' . $request->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Distributor suspended successfully.',
        ]);
    }

    // Reactivate distributor
    public function reactivate($id)
    {
        $distributor = Distributor::with('user')->find($id);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        $distributor->user->update([
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Distributor reactivated successfully.',
        ]);
    }

    // Get pending distributors only
    public function pending()
    {
        $distributors = Distributor::with('user')
            ->whereHas('user', function ($q) {
                $q->where('status', 'pending');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'count'   => $distributors->count(),
            'data'    => $distributors,
        ]);
    }
}