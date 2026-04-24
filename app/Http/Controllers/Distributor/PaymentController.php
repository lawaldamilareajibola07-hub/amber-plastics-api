<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    // Initialize Paystack payment
    public function initializePaystack(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'This order has already been paid.',
            ], 400);
        }

        // Amount to pay (balance due)
        $amountToPay = $order->total_amount - $order->amount_paid;

        // Create payment record
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id'  => $request->user()->id,
            'gateway'  => 'paystack',
            'amount'   => $amountToPay,
        ]);

        // Initialize Paystack
        $paystackSecretKey = config('services.paystack.secret'); // ✅ FIXED

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $paystackSecretKey,
            'Content-Type'  => 'application/json',
        ])->post('https://api.paystack.co/transaction/initialize', [
            'email'     => $request->user()->email,
            'amount'    => $amountToPay * 100, // Paystack uses kobo
            'reference' => $payment->reference,
            'metadata'  => [
                'order_number'   => $order->order_number,
                'distributor_id' => $request->user()->distributor->distributor_id,
            ],
        ]);

        $data = $response->json();

        if (!$data['status']) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize payment. Please try again.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment initialized successfully.',
            'data'    => [
                'payment_reference' => $payment->reference,
                'authorization_url' => $data['data']['authorization_url'],
                'access_code'       => $data['data']['access_code'],
                'amount'            => number_format($amountToPay, 2),
                'order_number'      => $order->order_number,
            ],
        ]);
    }

    // Verify Paystack payment
    public function verifyPaystack(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reference' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $payment = Payment::where('reference', $request->reference)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment record not found.',
            ], 404);
        }

        // Verify with Paystack
        $paystackSecretKey = config('services.paystack.secret'); // ✅ FIXED

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $paystackSecretKey,
        ])->get('https://api.paystack.co/transaction/verify/' . $request->reference);

        $data = $response->json();

        if (!$data['status'] || $data['data']['status'] !== 'success') {
            $payment->update(['status' => 'failed']);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed.',
            ], 400);
        }

        // Update payment
        $payment->update([
            'status'            => 'success',
            'gateway_reference' => $data['data']['id'],
            'gateway_response'  => $data['data'],
        ]);

        // Update order
        $order         = $payment->order;
        $newAmountPaid = $order->amount_paid + $payment->amount;
        $paymentStatus = $newAmountPaid >= $order->total_amount ? 'paid' : 'partial';

        $order->update([
            'amount_paid'    => $newAmountPaid,
            'payment_status' => $paymentStatus,
            'status'         => $paymentStatus === 'paid' ? 'confirmed' : $order->status,
        ]);

        // Send notification
        NotificationService::paymentConfirmed(
            $request->user()->id,
            $order->order_number,
            number_format($payment->amount, 2)
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment verified successfully.',
            'data'    => [
                'order_number'   => $order->order_number,
                'amount_paid'    => number_format($payment->amount, 2),
                'payment_status' => $paymentStatus,
                'order_status'   => $order->fresh()->status,
            ],
        ]);
    }

    // Initialize Flutterwave payment
    public function initializeFlutterwave(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $amountToPay = $order->total_amount - $order->amount_paid;
        $user        = $request->user();

        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'gateway'  => 'flutterwave',
            'amount'   => $amountToPay,
        ]);

        $flutterwaveSecretKey = config('services.flutterwave.secret'); // ✅ FIXED

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $flutterwaveSecretKey,
            'Content-Type'  => 'application/json',
        ])->post('https://api.flutterwave.com/v3/payments', [
            'tx_ref'       => $payment->reference,
            'amount'       => $amountToPay,
            'currency'     => 'NGN',
            'redirect_url' => url('/api/v1/payments/flutterwave/callback'),
            'customer'     => [
                'email'       => $user->email,
                'phonenumber' => $user->phone,
                'name'        => $user->full_name,
            ],
            'meta' => [
                'order_number' => $order->order_number,
            ],
        ]);

        $data = $response->json();

        if ($data['status'] !== 'success') {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize Flutterwave payment.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment initialized successfully.',
            'data'    => [
                'payment_reference' => $payment->reference,
                'payment_link'      => $data['data']['link'],
                'amount'            => number_format($amountToPay, 2),
                'order_number'      => $order->order_number,
            ],
        ]);
    }

    // Submit bank transfer details
    public function submitBankTransfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_number'       => 'required|string',
            'bank_name'          => 'required|string',
            'account_name'       => 'required|string',
            'transfer_reference' => 'required|string',
            'transfer_receipt'   => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'amount'             => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::where('order_number', $request->order_number)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        // Upload receipt
        $receiptPath = $request->file('transfer_receipt')
            ->store('receipts/transfers', 'public');

        // Create payment record
        $payment = Payment::create([
            'order_id'           => $order->id,
            'user_id'            => $request->user()->id,
            'gateway'            => 'bank_transfer',
            'amount'             => $request->amount,
            'status'             => 'pending',
            'bank_name'          => $request->bank_name,
            'account_name'       => $request->account_name,
            'transfer_reference' => $request->transfer_reference,
            'transfer_receipt'   => $receiptPath,
        ]);

        // Notify accountant
        NotificationService::sendToRole(
            'accountant',
            'Bank Transfer Submitted',
            "Distributor {$request->user()->distributor->business_name} submitted a bank transfer of ₦" . number_format($request->amount, 2) . " for order {$request->order_number}. Please verify.",
            'payment',
            'payment',
            $payment->reference
        );

        return response()->json([
            'success' => true,
            'message' => 'Bank transfer details submitted. Our team will verify within 24 hours.',
            'data'    => [
                'payment_reference' => $payment->reference,
                'amount'            => number_format($request->amount, 2),
                'order_number'      => $order->order_number,
                'status'            => 'pending verification',
            ],
        ]);
    }

    // Get payment history
    public function history(Request $request)
    {
        $payments = Payment::where('user_id', $request->user()->id)
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }
}