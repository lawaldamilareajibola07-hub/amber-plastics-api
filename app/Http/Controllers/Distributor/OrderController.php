<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    // Place order from cart
    public function placeOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_method'          => 'required|in:paystack,flutterwave,bank_transfer,wallet,credit',
            'delivery_type'           => 'required|in:delivery,pickup',
            'delivery_address'        => 'required_if:delivery_type,delivery|string',
            'delivery_city'           => 'required_if:delivery_type,delivery|string',
            'delivery_state'          => 'required_if:delivery_type,delivery|string',
            'scheduled_delivery_date' => 'nullable|date|after:today',
            'order_notes'             => 'nullable|string',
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

        // Get cart items
        $cartItems = Cart::with('product')
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty. Add products before placing an order.',
            ], 400);
        }

        // Calculate totals
        $subtotal    = $cartItems->sum('subtotal');
        $vatRate     = 0.075;
        $vatAmount   = $subtotal * $vatRate;
        $deliveryFee = $this->calculateDeliveryFee(
            $request->delivery_type,
            $request->delivery_state
        );
        $totalAmount = $subtotal + $vatAmount + $deliveryFee;

        DB::beginTransaction();

        try {
            // Create order
            $order = Order::create([
                'user_id'                 => $user->id,
                'distributor_id'          => $distributor->id,
                'payment_method'          => $request->payment_method,
                'subtotal'                => $subtotal,
                'vat_amount'              => $vatAmount,
                'delivery_fee'            => $deliveryFee,
                'total_amount'            => $totalAmount,
                'delivery_type'           => $request->delivery_type,
                'delivery_address'        => $request->delivery_address,
                'delivery_city'           => $request->delivery_city,
                'delivery_state'          => $request->delivery_state,
                'scheduled_delivery_date' => $request->scheduled_delivery_date,
                'order_notes'             => $request->order_notes,
            ]);

            // Create order items
            foreach ($cartItems as $cartItem) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $cartItem->product_id,
                    'product_name' => $cartItem->product->name,
                    'product_sku'  => $cartItem->product->sku,
                    'quantity'     => $cartItem->quantity,
                    'color'        => $cartItem->color,
                    'size'         => $cartItem->size,
                    'unit_price'   => $cartItem->unit_price,
                    'subtotal'     => $cartItem->subtotal,
                    'notes'        => $cartItem->notes,
                ]);

                // Deduct stock
                $cartItem->product->decrement('stock_quantity', $cartItem->quantity);

                // Update product stats
                $cartItem->product->increment('total_orders');
                $cartItem->product->increment('total_revenue', $cartItem->subtotal);
            }

            // Update distributor stats
            $distributor->increment('total_orders');
            $distributor->increment('total_spent', $totalAmount);

            // Clear cart
            Cart::where('user_id', $user->id)->delete();

            DB::commit();

            // Send notification (non-critical — order is saved even if this fails)
            try {
                NotificationService::orderPlaced($user->id, $order->order_number);
            } catch (\Exception $e) {
                Log::error('Order notification failed: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'data'    => [
                    'order_number'   => $order->order_number,
                    'status'         => $order->status,
                    'payment_method' => $order->payment_method,
                    'items_count'    => $cartItems->count(),
                    'subtotal'       => number_format($subtotal, 2),
                    'vat'            => number_format($vatAmount, 2),
                    'delivery_fee'   => number_format($deliveryFee, 2),
                    'total_amount'   => number_format($totalAmount, 2),
                    'qr_code'        => $order->qr_code,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Order failed. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // Get all orders
    public function index(Request $request)
    {
        $orders = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ]);
    }

    // Get single order
    public function show(Request $request, $orderNumber)
    {
        $order = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $order,
        ]);
    }

    // Reorder
    public function reorder(Request $request, $orderNumber)
    {
        $order = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $user   = $request->user();
        $tier   = $user->distributor->tier ?? 'bronze';
        $added  = [];
        $failed = [];

        foreach ($order->items as $item) {
            $product = $item->product;

            if (!$product || !$product->is_active) {
                $failed[] = $item->product_name . ' (no longer available)';
                continue;
            }

            if ($product->stock_quantity < $item->quantity) {
                $failed[] = $item->product_name . ' (insufficient stock)';
                continue;
            }

            $unitPrice = $product->getPriceForTier($tier);

            // Check if already in cart
            $existing = Cart::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => $existing->quantity + $item->quantity,
                    'subtotal' => $unitPrice * ($existing->quantity + $item->quantity),
                ]);
            } else {
                Cart::create([
                    'user_id'    => $user->id,
                    'product_id' => $product->id,
                    'quantity'   => $item->quantity,
                    'color'      => $item->color,
                    'unit_price' => $unitPrice,
                    'subtotal'   => $unitPrice * $item->quantity,
                ]);
            }

            $added[] = $item->product_name;
        }

        return response()->json([
            'success' => true,
            'message' => 'Items added to cart for reorder.',
            'data'    => [
                'added'  => $added,
                'failed' => $failed,
            ],
        ]);
    }

    // Cancel order
    public function cancel(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:5',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a cancellation reason.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        // Only pending or confirmed orders can be cancelled
        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'This order cannot be cancelled. It is already ' . $order->status . '.',
            ], 400);
        }

        // Restore stock
        foreach ($order->items as $item) {
            $item->product->increment('stock_quantity', $item->quantity);
        }

        $order->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $request->reason,
            'cancelled_at'        => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully.',
        ]);
    }

    // Calculate delivery fee by state
    private function calculateDeliveryFee(string $deliveryType, ?string $state): float
    {
        if ($deliveryType === 'pickup') {
            return 0;
        }

        $fees = [
            'Lagos'   => 5000,
            'Ogun'    => 7000,
            'Oyo'     => 10000,
            'Kano'    => 15000,
            'Abuja'   => 12000,
            'Rivers'  => 13000,
            'Delta'   => 11000,
            'Anambra' => 10000,
            'Enugu'   => 11000,
            'Kaduna'  => 14000,
        ];

        return $fees[$state] ?? 15000;
    }
}