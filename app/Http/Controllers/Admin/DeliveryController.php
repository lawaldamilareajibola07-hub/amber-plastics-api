<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SplitDelivery;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DeliveryController extends Controller
{
    // Confirm delivery via QR code scan
    public function confirmDelivery(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'qr_code'   => 'required|string',
            'pod_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Find order by QR code
        $order = Order::where('qr_code', $request->qr_code)->first();

        if (!$order) {
            // Check split deliveries
            $splitDelivery = SplitDelivery::where('qr_code', $request->qr_code)->first();

            if ($splitDelivery) {
                return $this->confirmSplitDelivery($request, $splitDelivery);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid QR code. Order not found.',
            ], 404);
        }

        if ($order->status === 'delivered') {
            return response()->json([
                'success' => false,
                'message' => 'This order has already been marked as delivered.',
            ], 400);
        }

        // Upload POD photo
        $podPhotoPath = null;
        if ($request->hasFile('pod_photo')) {
            $podPhotoPath = $request->file('pod_photo')
                ->store('pod/photos', 'public');
        }

        // Update order
        $order->update([
            'status'       => 'delivered',
            'pod_photo'    => $podPhotoPath,
            'delivered_at' => now(),
        ]);

        // Notify distributor
        NotificationService::orderStatusChanged(
            $order->user_id,
            $order->order_number,
            'delivered'
        );

        // Log activity
        ActivityLogService::log(
            $request,
            'confirm_delivery',
            'logistics',
            "Confirmed delivery of order {$order->order_number} via QR code scan",
            'order',
            $order->order_number
        );

        return response()->json([
            'success' => true,
            'message' => 'Delivery confirmed successfully.',
            'data'    => [
                'order_number'   => $order->order_number,
                'distributor'    => $order->distributor->business_name,
                'status'         => 'delivered',
                'delivered_at'   => now()->format('M d, Y H:i'),
            ],
        ]);
    }

    // Confirm split delivery
    private function confirmSplitDelivery(Request $request, SplitDelivery $splitDelivery)
    {
        $podPhotoPath = null;
        if ($request->hasFile('pod_photo')) {
            $podPhotoPath = $request->file('pod_photo')
                ->store('pod/photos', 'public');
        }

        $splitDelivery->update([
            'status'       => 'delivered',
            'pod_photo'    => $podPhotoPath,
            'delivered_at' => now(),
        ]);

        // Check if all batches delivered
        $order         = $splitDelivery->order;
        $allDelivered  = SplitDelivery::where('order_id', $order->id)
            ->where('status', '!=', 'delivered')
            ->count() === 0;

        if ($allDelivered) {
            $order->update([
                'status'       => 'delivered',
                'delivered_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Split delivery batch confirmed successfully.',
            'data'    => [
                'order_number'   => $order->order_number,
                'batch'          => $splitDelivery->batch_number,
                'all_delivered'  => $allDelivered,
            ],
        ]);
    }

    // Create split delivery
    public function createSplitDelivery(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'batches'               => 'required|array|min:2',
            'batches.*.items'       => 'required|array',
            'batches.*.notes'       => 'nullable|string',
            'batches.*.scheduled_date' => 'nullable|date|after:today',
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

        $created = [];
        foreach ($request->batches as $index => $batch) {
            $splitDelivery = SplitDelivery::create([
                'order_id'       => $order->id,
                'batch_number'   => $orderNumber . '-BATCH-' . ($index + 1),
                'batch_sequence' => $index + 1,
                'qr_code'        => Str::uuid(),
                'items'          => $batch['items'],
                'notes'          => $batch['notes'] ?? null,
                'scheduled_date' => $batch['scheduled_date'] ?? null,
            ]);

            $created[] = $splitDelivery->batch_number;
        }

        // Mark order as split delivery
        $order->update([
            'is_split_delivery'    => true,
            'split_delivery_count' => count($request->batches),
        ]);

        return response()->json([
            'success' => true,
            'message' => count($created) . ' delivery batches created successfully.',
            'data'    => [
                'order_number' => $orderNumber,
                'batches'      => $created,
            ],
        ]);
    }

    // Get split deliveries for an order
    public function getSplitDeliveries($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $batches = SplitDelivery::where('order_id', $order->id)
            ->orderBy('batch_sequence')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $batches,
        ]);
    }

    // Generate QR code image
    public function generateQRCode($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $qrCode = QrCode::size(300)
            ->format('png')
            ->generate($order->qr_code);

        return response($qrCode, 200, [
            'Content-Type'        => 'image/png',
            'Content-Disposition' => 'inline; filename="QR-' . $orderNumber . '.png"',
        ]);
    }
}