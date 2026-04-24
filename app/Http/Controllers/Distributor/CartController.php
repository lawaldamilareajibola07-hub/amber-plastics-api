<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    // Get cart
    public function index(Request $request)
    {
        $user = $request->user();
        $tier = $user->distributor->tier ?? 'bronze';

        $cartItems = Cart::with('product.category')
            ->where('user_id', $user->id)
            ->get();

        $subtotal    = $cartItems->sum('subtotal');
        $vatRate     = 0.075;
        $vatAmount   = $subtotal * $vatRate;
        $total       = $subtotal + $vatAmount;

        return response()->json([
            'success' => true,
            'data'    => [
                'items'      => $cartItems,
                'summary'    => [
                    'item_count' => $cartItems->count(),
                    'subtotal'   => number_format($subtotal, 2),
                    'vat'        => number_format($vatAmount, 2),
                    'vat_rate'   => '7.5%',
                    'total'      => number_format($total, 2),
                ],
                'tier'       => $tier,
            ],
        ]);
    }

    // Add to cart
    public function add(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
            'color'      => 'nullable|string',
            'size'       => 'nullable|string',
            'notes'      => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user    = $request->user();
        $tier    = $user->distributor->tier ?? 'bronze';
        $product = Product::find($request->product_id);

        // Check if product is active
        if (!$product->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This product is not available.',
            ], 400);
        }

        // Check stock
        if ($product->stock_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock. Only ' . $product->stock_quantity . ' units available.',
            ], 400);
        }

        // Check MOQ
        if ($request->quantity < $product->moq) {
            return response()->json([
                'success' => false,
                'message' => 'Minimum order quantity for this product is ' . $product->moq . ' units.',
            ], 400);
        }

        // Get price for tier
        $unitPrice = $product->getPriceForTier($tier);
        $subtotal  = $unitPrice * $request->quantity;

        // Check if product already in cart
        $existingItem = Cart::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->where('color', $request->color)
            ->first();

        if ($existingItem) {
            // Update quantity
            $newQuantity = $existingItem->quantity + $request->quantity;

            // Check stock for new quantity
            if ($product->stock_quantity < $newQuantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock for the requested quantity.',
                ], 400);
            }

            $existingItem->update([
                'quantity' => $newQuantity,
                'subtotal' => $unitPrice * $newQuantity,
            ]);

            $cartItem = $existingItem;
        } else {
            // Add new item
            $cartItem = Cart::create([
                'user_id'    => $user->id,
                'product_id' => $request->product_id,
                'quantity'   => $request->quantity,
                'color'      => $request->color,
                'size'       => $request->size,
                'unit_price' => $unitPrice,
                'subtotal'   => $subtotal,
                'notes'      => $request->notes,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $product->name . ' added to cart successfully.',
            'data'    => $cartItem->load('product'),
        ], 201);
    }

    // Update cart item
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user     = $request->user();
        $cartItem = Cart::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$cartItem) {
            return response()->json([
                'success' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        $product = $cartItem->product;

        // Check MOQ
        if ($request->quantity < $product->moq) {
            return response()->json([
                'success' => false,
                'message' => 'Minimum order quantity is ' . $product->moq . ' units.',
            ], 400);
        }

        // Check stock
        if ($product->stock_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock. Only ' . $product->stock_quantity . ' units available.',
            ], 400);
        }

        $cartItem->update([
            'quantity' => $request->quantity,
            'subtotal' => $cartItem->unit_price * $request->quantity,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Cart updated successfully.',
            'data'    => $cartItem->load('product'),
        ]);
    }

    // Remove from cart
    public function remove(Request $request, $id)
    {
        $cartItem = Cart::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$cartItem) {
            return response()->json([
                'success' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        $cartItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart.',
        ]);
    }

    // Clear cart
    public function clear(Request $request)
    {
        Cart::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Cart cleared successfully.',
        ]);
    }
}