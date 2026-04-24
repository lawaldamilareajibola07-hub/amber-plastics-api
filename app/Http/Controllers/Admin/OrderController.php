<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    // Get all orders
    public function index(Request $request)
    {
        $query = Order::with([
            'distributor.user',
            'items.product'
        ])->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by payment status
        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by state
        if ($request->state) {
            $query->where('delivery_state', $request->state);
        }

        // Filter by date range
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Search by order number or distributor
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('distributor', function ($q) use ($request) {
                      $q->where('business_name', 'like', '%' . $request->search . '%')
                        ->orWhere('distributor_id', 'like', '%' . $request->search . '%');
                  });
            });
        }

        $orders = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ]);
    }

    // Get single order
    public function show($orderNumber)
    {
        $order = Order::with([
            'distributor.user',
            'items.product',
        ])->where('order_number', $orderNumber)->first();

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

    // Update order status
    public function updateStatus(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:confirmed,packed,dispatched,delivered,cancelled',
            'notes'  => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        // Prevent going backwards in status
        $statusOrder = [
            'pending'    => 1,
            'confirmed'  => 2,
            'packed'     => 3,
            'dispatched' => 4,
            'delivered'  => 5,
            'cancelled'  => 6,
        ];

        if (
            $request->status !== 'cancelled' &&
            $statusOrder[$request->status] < $statusOrder[$order->status]
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot move order backwards. Current status is ' . $order->status . '.',
            ], 400);
        }

        $updateData = [
            'status'      => $request->status,
            'admin_notes' => $request->notes,
        ];

        // Set delivered_at when delivered
        if ($request->status === 'delivered') {
            $updateData['delivered_at'] = now();
        }

        // Set cancelled_at when cancelled
        if ($request->status === 'cancelled') {
            $updateData['cancelled_at']        = now();
            $updateData['cancellation_reason'] = $request->notes;

            // Restore stock
            foreach ($order->items as $item) {
                $item->product->increment('stock_quantity', $item->quantity);
            }
        }

        $order->update($updateData);

        // Log activity
        ActivityLogService::log(
            $request,
            'update_status',
            'order',
            "Updated order {$orderNumber} status to {$request->status}",
            'order',
            $orderNumber
        );

        return response()->json([
            'success' => true,
            'message' => 'Order status updated to ' . $request->status . ' successfully.',
            'data'    => [
                'order_number' => $order->order_number,
                'status'       => $order->status,
                'updated_at'   => $order->updated_at,
            ],
        ]);
    }

    // Confirm payment
    public function confirmPayment(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'amount_paid'       => 'required|numeric|min:1',
            'payment_method'    => 'required|in:paystack,flutterwave,bank_transfer,wallet,credit',
            'payment_reference' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $newAmountPaid = $order->amount_paid + $request->amount_paid;

        // Determine payment status
        if ($newAmountPaid >= $order->total_amount) {
            $paymentStatus = 'paid';
        } elseif ($newAmountPaid > 0) {
            $paymentStatus = 'partial';
        } else {
            $paymentStatus = 'unpaid';
        }

        $order->update([
            'amount_paid'    => $newAmountPaid,
            'payment_status' => $paymentStatus,
            'payment_method' => $request->payment_method,
        ]);

        // Auto confirm order when fully paid
        if ($paymentStatus === 'paid' && $order->status === 'pending') {
            $order->update(['status' => 'confirmed']);
        }

        // Log activity
        ActivityLogService::log(
            $request,
            'confirm_payment',
            'order',
            "Confirmed payment of ₦" . number_format($request->amount_paid, 2) . " for order {$orderNumber}",
            'order',
            $orderNumber
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment of ₦' . number_format($request->amount_paid, 2) . ' confirmed successfully.',
            'data'    => [
                'order_number'   => $order->order_number,
                'amount_paid'    => number_format($newAmountPaid, 2),
                'total_amount'   => number_format($order->total_amount, 2),
                'balance_due'    => number_format($order->total_amount - $newAmountPaid, 2),
                'payment_status' => $paymentStatus,
                'order_status'   => $order->fresh()->status,
            ],
        ]);
    }

    // Add waybill / logistics info
    public function addLogistics(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'waybill_number'    => 'required|string',
            'logistics_partner' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $order->update([
            'waybill_number'    => $request->waybill_number,
            'logistics_partner' => $request->logistics_partner,
            'status'            => 'dispatched',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logistics information added. Order marked as dispatched.',
            'data'    => [
                'order_number'      => $order->order_number,
                'waybill_number'    => $order->waybill_number,
                'logistics_partner' => $order->logistics_partner,
                'status'            => $order->status,
            ],
        ]);
    }

    // Get order summary stats
    public function stats()
    {
        $stats = [
            'total_orders'      => Order::count(),
            'pending_orders'    => Order::where('status', 'pending')->count(),
            'confirmed_orders'  => Order::where('status', 'confirmed')->count(),
            'dispatched_orders' => Order::where('status', 'dispatched')->count(),
            'delivered_orders'  => Order::where('status', 'delivered')->count(),
            'cancelled_orders'  => Order::where('status', 'cancelled')->count(),
            'unpaid_orders'     => Order::where('payment_status', 'unpaid')->count(),
            'total_revenue'     => Order::where('payment_status', 'paid')
                                        ->sum('total_amount'),
            'revenue_today'     => Order::where('payment_status', 'paid')
                                        ->whereDate('created_at', today())
                                        ->sum('total_amount'),
            'orders_today'      => Order::whereDate('created_at', today())->count(),
        ];

        return response()->json([
            'success' => true,
            'data'    => $stats,
        ]);
    }
}