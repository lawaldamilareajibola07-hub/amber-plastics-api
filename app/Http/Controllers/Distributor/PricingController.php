<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Discount;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\VolumeDiscount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PricingController extends Controller
{
    // Apply discount code to order
    public function applyDiscount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code'         => 'required|string',
            'order_number' => 'required|string',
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

        $discount = Discount::where('code', strtoupper($request->code))->first();

        if (!$discount) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid discount code.',
            ], 404);
        }

        if (!$discount->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'This discount code has expired or is no longer valid.',
            ], 400);
        }

        // Check if first order only
        if ($discount->first_order_only && $distributor->total_orders > 0) {
            return response()->json([
                'success' => false,
                'message' => 'This discount code is only valid for first-time orders.',
            ], 400);
        }

        // Check applicable tiers
        if ($discount->applicable_tiers &&
            !in_array($distributor->tier, $discount->applicable_tiers)) {
            return response()->json([
                'success' => false,
                'message' => 'This discount code is not available for your tier.',
            ], 400);
        }

        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        // Calculate discount amount
        $discountAmount = $discount->calculateDiscount($order->subtotal);

        if ($discountAmount === 0 && $discount->type !== 'free_delivery') {
            return response()->json([
                'success' => false,
                'message' => 'Minimum order amount of ₦' . number_format($discount->minimum_order, 2) . ' required for this discount.',
            ], 400);
        }

        // Apply discount to order
        $deliveryDiscount = $discount->type === 'free_delivery' ? $order->delivery_fee : 0;
        $totalDiscount    = $discountAmount + $deliveryDiscount;
        $newTotal         = max(0, $order->total_amount - $totalDiscount);

        $order->update([
            'discount_amount' => $totalDiscount,
            'total_amount'    => $newTotal,
            'delivery_fee'    => $discount->type === 'free_delivery' ? 0 : $order->delivery_fee,
        ]);

        // Increment usage count
        $discount->increment('usage_count');

        return response()->json([
            'success' => true,
            'message' => 'Discount code applied successfully.',
            'data'    => [
                'code'            => $discount->code,
                'discount_type'   => $discount->type,
                'discount_amount' => number_format($totalDiscount, 2),
                'new_total'       => number_format($newTotal, 2),
            ],
        ]);
    }

    // Get active flash sales
    public function flashSales(Request $request)
    {
        $tier = $request->user()->distributor->tier ?? 'bronze';

        $sales = FlashSale::with('product')
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->get()
            ->map(function ($sale) use ($tier) {
                return [
                    'id'                  => $sale->id,
                    'name'                => $sale->name,
                    'product'             => $sale->product->name,
                    'product_id'          => $sale->product_id,
                    'discount_percentage' => $sale->discount_percentage,
                    'original_price'      => $sale->{'original_price_' . $tier},
                    'sale_price'          => $sale->getSalePriceForTier($tier),
                    'time_remaining'      => $sale->time_remaining,
                    'ends_at'             => $sale->ends_at,
                    'stock_limit'         => $sale->stock_limit,
                    'sold_count'          => $sale->sold_count,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $sales,
        ]);
    }

    // Get volume discounts for a product
    public function volumeDiscounts($productId)
    {
        $discounts = VolumeDiscount::where('product_id', $productId)
            ->where('is_active', true)
            ->orderBy('min_quantity')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $discounts,
        ]);
    }

    // Get active bundles
    public function bundles()
    {
        $bundles = Bundle::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $bundles,
        ]);
    }
}