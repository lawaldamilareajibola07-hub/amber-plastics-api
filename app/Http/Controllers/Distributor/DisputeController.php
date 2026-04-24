<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DisputeController extends Controller
{
    // Get all disputes
    public function index(Request $request)
    {
        $disputes = Dispute::with('order')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $disputes,
        ]);
    }

    // Raise a dispute
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number' => 'required|string',
            'type'         => 'required|in:wrong_item,damaged_item,missing_item,wrong_quantity,quality_issue,delivery_issue,other',
            'description'  => 'required|string|min:20',
            'evidence'     => 'nullable|array',
            'evidence.*'   => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user  = $request->user();
        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        // Check if dispute already exists
        $existing = Dispute::where('order_id', $order->id)
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['resolved', 'closed', 'rejected'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active dispute for this order. Reference: ' . $existing->reference,
            ], 400);
        }

        // Upload evidence files
        $evidencePaths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $evidencePaths[] = $file->store('disputes/evidence', 'public');
            }
        }

        $dispute = Dispute::create([
            'order_id'    => $order->id,
            'user_id'     => $user->id,
            'type'        => $request->type,
            'description' => $request->description,
            'evidence'    => $evidencePaths,
        ]);

        // Notify support and sales
        NotificationService::sendToRole(
            'customer_support',
            'New Dispute Raised',
            "{$user->distributor->business_name} raised a dispute on order {$order->order_number}. Type: " . ucfirst(str_replace('_', ' ', $request->type)) . ". Reference: {$dispute->reference}",
            'dispute',
            'dispute',
            $dispute->reference
        );

        NotificationService::sendToRole(
            'sales_manager',
            'New Dispute Raised',
            "{$user->distributor->business_name} raised a dispute on order {$order->order_number}. Reference: {$dispute->reference}",
            'dispute'
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute raised successfully. Our team will review and respond within 24-48 hours.',
            'data'    => [
                'reference'    => $dispute->reference,
                'order_number' => $order->order_number,
                'type'         => $dispute->type,
                'status'       => $dispute->status,
            ],
        ], 201);
    }

    // Get single dispute
    public function show(Request $request, $reference)
    {
        $dispute = Dispute::with('order')
            ->where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->first();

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
}