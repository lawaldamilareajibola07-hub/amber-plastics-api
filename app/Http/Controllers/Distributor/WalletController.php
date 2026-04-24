<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WalletTransaction;
use App\Services\NotificationService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class WalletController extends Controller
{
    // ─────────────────────────────────────────────
    // Get wallet balance and transactions
    // ─────────────────────────────────────────────
    public function index(Request $request)
    {
        try {
            $distributor = $request->user()->distributor;

            if (!$distributor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Distributor profile not found.',
                ], 404);
            }

            $transactions = WalletTransaction::where('distributor_id', $distributor->id)
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data'    => [
                    'balance'      => number_format($distributor->wallet_balance, 2),
                    'transactions' => $transactions,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Wallet index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch wallet data.',
            ], 500);
        }
    }

    // ─────────────────────────────────────────────
    // Initialize wallet top up via Paystack
    // ─────────────────────────────────────────────
    public function topUp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user        = $request->user();
            $distributor = $user->distributor;

            if (!$distributor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Distributor profile not found.',
                ], 404);
            }

            // Generate a unique reference
            $reference = 'WAL-' . strtoupper(uniqid()) . '-' . time();

            // Create a pending wallet transaction
            $transaction = WalletTransaction::create([
                'distributor_id' => $distributor->id,
                'type'           => 'credit',
                'amount'         => $request->amount,
                'balance_before' => $distributor->wallet_balance,
                'balance_after'  => $distributor->wallet_balance + $request->amount,
                'description'    => 'Wallet top up via Paystack',
                'reference'      => $reference,
                'status'         => 'pending',
            ]);

            // FIX: Read from config/services.php → 'paystack' → 'secret'
            $paystackSecretKey = config('services.paystack.secret');

            if (!$paystackSecretKey) {
                Log::error('Paystack secret key is missing from config/services.php');
                $transaction->update(['status' => 'failed']);
                return response()->json([
                    'success' => false,
                    'message' => 'Payment gateway is not configured. Please contact support.',
                ], 500);
            }

            // Initialize transaction with Paystack
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $paystackSecretKey,
                'Content-Type'  => 'application/json',
            ])->post('https://api.paystack.co/transaction/initialize', [
                'email'     => $user->email,
                'amount'    => (int) ($request->amount * 100), // Paystack expects kobo
                'reference' => $reference,
                'metadata'  => [
                    'type'           => 'wallet_topup',
                    'distributor_id' => $distributor->id,
                ],
            ]);

            $data = $response->json();

            // Check if Paystack returned a failure
            if (!isset($data['status']) || !$data['status']) {
                $transaction->update(['status' => 'failed']);
                Log::error('Paystack initialization failed: ' . json_encode($data));

                return response()->json([
                    'success' => false,
                    'message' => $data['message'] ?? 'Failed to initialize top up. Please try again.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Top up initialized successfully.',
                'data'    => [
                    'reference'         => $reference,
                    'amount'            => number_format($request->amount, 2),
                    'authorization_url' => $data['data']['authorization_url'],
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Wallet topUp error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while initializing top up.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    // ─────────────────────────────────────────────
    // Verify wallet top up after Paystack callback
    // ─────────────────────────────────────────────
    public function verifyTopUp(Request $request)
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

        try {
            $transaction = WalletTransaction::where('reference', $request->reference)
                ->where('status', 'pending')
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found or already processed.',
                ], 404);
            }

            // FIX: Read from config/services.php → 'paystack' → 'secret'
            $paystackSecretKey = config('services.paystack.secret');

            if (!$paystackSecretKey) {
                Log::error('Paystack secret key is missing from config/services.php');
                return response()->json([
                    'success' => false,
                    'message' => 'Payment gateway is not configured. Please contact support.',
                ], 500);
            }

            // Verify with Paystack
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $paystackSecretKey,
            ])->get('https://api.paystack.co/transaction/verify/' . $request->reference);

            $data = $response->json();

            // Check Paystack verification response
            if (!isset($data['status']) || !$data['status'] || $data['data']['status'] !== 'success') {
                $transaction->update(['status' => 'failed']);
                Log::warning('Paystack verification failed: ' . json_encode($data));

                return response()->json([
                    'success' => false,
                    'message' => 'Top up verification failed. Payment was not successful.',
                ], 400);
            }

            // Credit the distributor's wallet
            $distributor = $transaction->distributor;

            WalletService::credit(
                $distributor,
                $transaction->amount,
                'Wallet top up via Paystack',
                'wallet_transaction',
                $transaction->reference
            );

            // Mark transaction as successful
            $transaction->update(['status' => 'success']);

            // Notify the distributor
            NotificationService::send(
                $distributor->user_id,
                'Wallet Topped Up',
                '₦' . number_format($transaction->amount, 2) . ' has been added to your wallet.',
                'wallet'
            );

            return response()->json([
                'success' => true,
                'message' => 'Wallet topped up successfully.',
                'data'    => [
                    'amount_added' => number_format($transaction->amount, 2),
                    'new_balance'  => number_format($distributor->fresh()->wallet_balance, 2),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Wallet verifyTopUp error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while verifying top up.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    // ─────────────────────────────────────────────
    // Pay for order using wallet balance
    // ─────────────────────────────────────────────
    public function payWithWallet(Request $request)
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

        try {
            $user        = $request->user();
            $distributor = $user->distributor;

            if (!$distributor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Distributor profile not found.',
                ], 404);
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

            if ($order->payment_status === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'This order has already been paid.',
                ], 400);
            }

            $amountDue = $order->total_amount - $order->amount_paid;

            // Check wallet balance is sufficient
            if ($distributor->wallet_balance < $amountDue) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient wallet balance. Your balance is ₦'
                        . number_format($distributor->wallet_balance, 2)
                        . ' but ₦' . number_format($amountDue, 2) . ' is required.',
                ], 400);
            }

            // Debit wallet
            WalletService::debit(
                $distributor,
                $amountDue,
                'Payment for order ' . $order->order_number,
                'order',
                $order->order_number
            );

            // Create payment record
            Payment::create([
                'order_id' => $order->id,
                'user_id'  => $user->id,
                'gateway'  => 'wallet',
                'amount'   => $amountDue,
                'status'   => 'success',
            ]);

            // Update order status
            $order->update([
                'amount_paid'    => $order->total_amount,
                'payment_status' => 'paid',
                'status'         => 'confirmed',
            ]);

            // Notify distributor of payment confirmation
            NotificationService::paymentConfirmed(
                $user->id,
                $order->order_number,
                number_format($amountDue, 2)
            );

            return response()->json([
                'success' => true,
                'message' => 'Order paid successfully from wallet.',
                'data'    => [
                    'order_number'   => $order->order_number,
                    'amount_paid'    => number_format($amountDue, 2),
                    'new_balance'    => number_format($distributor->fresh()->wallet_balance, 2),
                    'order_status'   => 'confirmed',
                    'payment_status' => 'paid',
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Wallet payWithWallet error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing wallet payment.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}