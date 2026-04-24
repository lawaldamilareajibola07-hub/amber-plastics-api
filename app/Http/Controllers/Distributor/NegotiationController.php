<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\PriceNegotiation;
use App\Models\Product;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NegotiationController extends Controller
{
    // Get all negotiations
    public function index(Request $request)
    {
        $negotiations = PriceNegotiation::with('product')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $negotiations,
        ]);
    }

    // Request price negotiation
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id'        => 'required|exists:products,id',
            'quantity'          => 'required|integer|min:1',
            'requested_price'   => 'required|numeric|min:1',
            'distributor_notes' => 'nullable|string',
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
        $product     = Product::find($request->product_id);
        $tier        = $distributor->tier ?? 'bronze';
        $standardPrice = $product->getPriceForTier($tier);

        // Check if requested price is lower than standard
        if ($request->requested_price >= $standardPrice) {
            return response()->json([
                'success' => false,
                'message' => "Your requested price ₦" . number_format($request->requested_price, 2) . " is not lower than your current tier price of ₦" . number_format($standardPrice, 2) . ".",
            ], 400);
        }

        // Check for active negotiation on same product
        $existing = PriceNegotiation::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->whereNotIn('status', ['approved', 'rejected', 'expired'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => "You already have an active price negotiation for this product. Reference: {$existing->reference}",
            ], 400);
        }

        $negotiation = PriceNegotiation::create([
            'user_id'           => $user->id,
            'product_id'        => $request->product_id,
            'quantity'          => $request->quantity,
            'standard_price'    => $standardPrice,
            'requested_price'   => $request->requested_price,
            'distributor_notes' => $request->distributor_notes,
            'expires_at'        => now()->addDays(7),
        ]);

        // Notify Sales Manager
        NotificationService::sendToRole(
            'sales_manager',
            'Price Negotiation Request',
            "{$distributor->business_name} is requesting a custom price of ₦" . number_format($request->requested_price, 2) . " for {$product->name} (Qty: " . number_format($request->quantity) . "). Standard price: ₦" . number_format($standardPrice, 2) . ".",
            'negotiation',
            'negotiation',
            $negotiation->reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Price negotiation request submitted. Our sales team will respond within 24 hours.',
            'data'    => [
                'reference'      => $negotiation->reference,
                'product'        => $product->name,
                'quantity'       => $request->quantity,
                'standard_price' => number_format($standardPrice, 2),
                'requested_price'=> number_format($request->requested_price, 2),
                'expires_at'     => $negotiation->expires_at->format('M d, Y'),
            ],
        ], 201);
    }

    // Accept counter offer
    public function acceptOffer(Request $request, $reference)
    {
        $negotiation = PriceNegotiation::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->where('status', 'counter_offered')
            ->first();

        if (!$negotiation) {
            return response()->json([
                'success' => false,
                'message' => 'Negotiation not found or no counter offer available.',
            ], 404);
        }

        $negotiation->update([
            'status'      => 'approved',
            'final_price' => $negotiation->offered_price,
        ]);

        // Notify Sales Manager
        NotificationService::send(
            $negotiation->handled_by,
            'Counter Offer Accepted',
            "{$request->user()->distributor->business_name} accepted your counter offer of ₦" . number_format($negotiation->offered_price, 2) . " for {$negotiation->product->name}.",
            'negotiation'
        );

        return response()->json([
            'success' => true,
            'message' => 'Counter offer accepted. You can now place your order at the negotiated price.',
            'data'    => [
                'reference'   => $negotiation->reference,
                'final_price' => number_format($negotiation->final_price, 2),
                'quantity'    => $negotiation->quantity,
                'total'       => number_format($negotiation->final_price * $negotiation->quantity, 2),
            ],
        ]);
    }

    // Reject counter offer
    public function rejectOffer(Request $request, $reference)
    {
        $negotiation = PriceNegotiation::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->where('status', 'counter_offered')
            ->first();

        if (!$negotiation) {
            return response()->json([
                'success' => false,
                'message' => 'Negotiation not found or no counter offer available.',
            ], 404);
        }

        $negotiation->update(['status' => 'rejected']);

        return response()->json([
            'success' => true,
            'message' => 'Counter offer rejected. You can submit a new negotiation request.',
        ]);
    }
}