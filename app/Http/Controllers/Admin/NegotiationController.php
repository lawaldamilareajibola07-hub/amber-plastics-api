<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceNegotiation;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NegotiationController extends Controller
{
    // Get all negotiations
    public function index(Request $request)
    {
        $query = PriceNegotiation::with([
            'user.distributor',
            'product',
            'handledBy',
        ])->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $negotiations = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $negotiations,
        ]);
    }

    // Approve negotiation
    public function approve(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'final_price' => 'required|numeric|min:1',
            'admin_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $negotiation = PriceNegotiation::where('reference', $reference)->first();

        if (!$negotiation) {
            return response()->json([
                'success' => false,
                'message' => 'Negotiation not found.',
            ], 404);
        }

        $negotiation->update([
            'status'      => 'approved',
            'final_price' => $request->final_price,
            'handled_by'  => $request->user()->id,
            'admin_notes' => $request->admin_notes,
        ]);

        // Notify distributor
        NotificationService::send(
            $negotiation->user_id,
            'Price Negotiation Approved',
            "Your price negotiation {$negotiation->reference} for {$negotiation->product->name} has been APPROVED at ₦" . number_format($request->final_price, 2) . " per unit. Valid for 7 days.",
            'negotiation',
            'negotiation',
            $negotiation->reference,
            true,
            'negotiation_approved',
            [
                'reference'   => $negotiation->reference,
                'product'     => $negotiation->product->name,
                'final_price' => $request->final_price,
                'quantity'    => $negotiation->quantity,
            ]
        );

        ActivityLogService::log(
            $request,
            'approve_negotiation',
            'negotiation',
            "Approved price negotiation {$reference} at ₦" . number_format($request->final_price, 2),
            'negotiation',
            $reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Price negotiation approved successfully.',
            'data'    => $negotiation->fresh(),
        ]);
    }

    // Counter offer
    public function counterOffer(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'offered_price' => 'required|numeric|min:1',
            'admin_notes'   => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $negotiation = PriceNegotiation::where('reference', $reference)->first();

        if (!$negotiation) {
            return response()->json([
                'success' => false,
                'message' => 'Negotiation not found.',
            ], 404);
        }

        $negotiation->update([
            'status'        => 'counter_offered',
            'offered_price' => $request->offered_price,
            'handled_by'    => $request->user()->id,
            'admin_notes'   => $request->admin_notes,
        ]);

        // Notify distributor
        NotificationService::send(
            $negotiation->user_id,
            'Price Counter Offer',
            "We have a counter offer for your negotiation {$negotiation->reference} on {$negotiation->product->name}. Our offer: ₦" . number_format($request->offered_price, 2) . " per unit. Please accept or reject within 48 hours.",
            'negotiation',
            'negotiation',
            $negotiation->reference,
            true,
            'negotiation_counter',
            [
                'reference'     => $negotiation->reference,
                'offered_price' => $request->offered_price,
                'product'       => $negotiation->product->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Counter offer sent to distributor.',
            'data'    => $negotiation->fresh(),
        ]);
    }

    // Reject negotiation
    public function reject(Request $request, $reference)
    {
        $validator = Validator::make($request->all(), [
            'admin_notes' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a reason for rejection.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $negotiation = PriceNegotiation::where('reference', $reference)->first();

        if (!$negotiation) {
            return response()->json([
                'success' => false,
                'message' => 'Negotiation not found.',
            ], 404);
        }

        $negotiation->update([
            'status'      => 'rejected',
            'handled_by'  => $request->user()->id,
            'admin_notes' => $request->admin_notes,
        ]);

        // Notify distributor
        NotificationService::send(
            $negotiation->user_id,
            'Price Negotiation Update',
            "Your price negotiation {$negotiation->reference} for {$negotiation->product->name} could not be approved at this time. Reason: {$request->admin_notes}",
            'negotiation'
        );

        return response()->json([
            'success' => true,
            'message' => 'Negotiation rejected.',
        ]);
    }

    // Stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total'           => PriceNegotiation::count(),
                'pending'         => PriceNegotiation::where('status', 'pending')->count(),
                'under_review'    => PriceNegotiation::where('status', 'under_review')->count(),
                'counter_offered' => PriceNegotiation::where('status', 'counter_offered')->count(),
                'approved'        => PriceNegotiation::where('status', 'approved')->count(),
                'rejected'        => PriceNegotiation::where('status', 'rejected')->count(),
            ],
        ]);
    }
}