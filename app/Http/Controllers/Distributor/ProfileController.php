<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    // Get profile
    public function index(Request $request)
    {
        $user        = $request->user();
        $distributor = $user->distributor;

        // Tier progress
        $tierThresholds = [
            'bronze'   => 0,
            'silver'   => 500000,
            'gold'     => 2000000,
            'platinum' => 5000000,
        ];

        $nextTier = match($distributor->tier) {
            'bronze'   => 'silver',
            'silver'   => 'gold',
            'gold'     => 'platinum',
            'platinum' => null,
        };

        $tierProgress = null;
        if ($nextTier) {
            $target       = $tierThresholds[$nextTier];
            $current      = $distributor->total_spent;
            $percentage   = min(round(($current / $target) * 100, 1), 100);
            $tierProgress = [
                'current_tier'    => $distributor->tier,
                'next_tier'       => $nextTier,
                'current_spent'   => number_format($current, 2),
                'target'          => number_format($target, 2),
                'remaining'       => number_format(max($target - $current, 0), 2),
                'percentage'      => $percentage,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'user'         => [
                    'id'         => $user->id,
                    'full_name'  => $user->full_name,
                    'email'      => $user->email,
                    'phone'      => $user->phone,
                    'avatar'     => $user->avatar,
                    'last_login' => $user->last_login_at,
                ],
                'distributor'  => $distributor,
                'tier_progress'=> $tierProgress,
                'summary'      => [
                    'total_orders'     => $distributor->total_orders,
                    'total_spent'      => number_format($distributor->total_spent, 2),
                    'wallet_balance'   => number_format($distributor->wallet_balance, 2),
                    'credit_limit'     => number_format($distributor->credit_limit, 2),
                    'credit_used'      => number_format($distributor->credit_used, 2),
                    'available_credit' => number_format($distributor->available_credit, 2),
                ],
            ],
        ]);
    }

    // Update profile
    public function update(Request $request)
    {
        $user        = $request->user();
        $distributor = $user->distributor;

        $validator = Validator::make($request->all(), [
            'first_name'       => 'sometimes|string|max:100',
            'last_name'        => 'sometimes|string|max:100',
            'phone'            => 'sometimes|string|unique:users,phone,' . $user->id,
            'business_name'    => 'sometimes|string|max:200',
            'business_address' => 'sometimes|string',
            'city'             => 'sometimes|string',
            'state'            => 'sometimes|string',
            'contact_person'   => 'sometimes|string',
            'contact_phone'    => 'sometimes|string',
            'contact_email'    => 'sometimes|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Update user
        $user->update($request->only([
            'first_name',
            'last_name',
            'phone',
        ]));

        // Update distributor
        $distributor->update($request->only([
            'business_name',
            'business_address',
            'city',
            'state',
            'contact_person',
            'contact_phone',
            'contact_email',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => [
                'user'        => $user->fresh(),
                'distributor' => $distributor->fresh(),
            ],
        ]);
    }

    // Change password
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 400);
        }

        $user->update(['password' => $request->new_password]);

        // Revoke all other tokens
        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully. All other sessions have been logged out.',
        ]);
    }

    // Statement of account
    public function statement(Request $request)
    {
        $user        = $request->user();
        $distributor = $user->distributor;

        $query = Order::where('user_id', $user->id)
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $orders = $query->get();

        $statement = $orders->map(function ($order) {
            return [
                'date'           => $order->created_at->format('M d, Y'),
                'order_number'   => $order->order_number,
                'items_count'    => $order->items()->count(),
                'total_amount'   => number_format($order->total_amount, 2),
                'amount_paid'    => number_format($order->amount_paid, 2),
                'balance_due'    => number_format($order->balance_due, 2),
                'payment_status' => $order->payment_status,
                'order_status'   => $order->status,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'distributor'    => $distributor->business_name,
                'distributor_id' => $distributor->distributor_id,
                'period'         => [
                    'from' => $request->from_date ?? 'All time',
                    'to'   => $request->to_date ?? now()->format('M d, Y'),
                ],
                'summary'        => [
                    'total_orders'  => $orders->count(),
                    'total_value'   => number_format($orders->sum('total_amount'), 2),
                    'total_paid'    => number_format($orders->sum('amount_paid'), 2),
                    'total_balance' => number_format($orders->sum('total_amount') - $orders->sum('amount_paid'), 2),
                ],
                'transactions'   => $statement,
            ],
        ]);
    }

    // Get order history
    public function orderHistory(Request $request)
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

    // Wishlist — save a product
    public function addToWishlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $distributor = $request->user()->distributor;

        // Get existing wishlist
        $wishlist   = json_decode($distributor->notes ?? '{}', true);
        $wishlist   = is_array($wishlist) ? $wishlist : [];
        $productIds = $wishlist['wishlist'] ?? [];

        if (!in_array($request->product_id, $productIds)) {
            $productIds[] = $request->product_id;
        }

        $wishlist['wishlist'] = $productIds;
        $distributor->update(['notes' => json_encode($wishlist)]);

        return response()->json([
            'success' => true,
            'message' => 'Product added to wishlist.',
        ]);
    }
}