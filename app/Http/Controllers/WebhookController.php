<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WalletTransaction;
use App\Services\ActivityLogService;
use App\Services\EmailService;
use App\Services\NotificationService;
use App\Services\SMSService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    // ── PAYSTACK WEBHOOK ──────────────────────────────────────

    public function paystack(Request $request)
    {
        // Verify webhook signature
        $paystackSecretKey = config('paystack.secretKey');
        $signature         = $request->header('x-paystack-signature');
        $payload           = $request->getContent();

        if ($signature !== hash_hmac('sha512', $payload, $paystackSecretKey)) {
            Log::warning('Invalid Paystack webhook signature');
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = $request->input('event');
        $data  = $request->input('data');

        Log::info("Paystack webhook received: {$event}");

        match($event) {
            'charge.success' => $this->handlePaystackSuccess($data),
            'transfer.success' => $this->handlePaystackTransferSuccess($data),
            'transfer.failed'  => $this->handlePaystackTransferFailed($data),
            default            => null,
        };

        return response()->json(['message' => 'Webhook received'], 200);
    }

    private function handlePaystackSuccess(array $data): void
    {
        $reference = $data['reference'];
        $amount    = $data['amount'] / 100; // Convert from kobo

        // Find payment record
        $payment = Payment::where('reference', $reference)
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            // Check if wallet topup
            $walletTransaction = WalletTransaction::where('reference', $reference)
                ->where('status', 'pending')
                ->first();

            if ($walletTransaction) {
                $this->processWalletTopUp($walletTransaction, $amount);
                return;
            }

            Log::warning("Paystack webhook: Payment not found for reference {$reference}");
            return;
        }

        // Update payment
        $payment->update([
            'status'            => 'success',
            'gateway_reference' => $data['id'],
            'gateway_response'  => $data,
        ]);

        // Process order payment
        $this->processOrderPayment($payment, $amount);
    }

    private function handlePaystackTransferSuccess(array $data): void
    {
        Log::info('Paystack transfer success: ' . json_encode($data));
    }

    private function handlePaystackTransferFailed(array $data): void
    {
        Log::warning('Paystack transfer failed: ' . json_encode($data));
    }

    // ── FLUTTERWAVE WEBHOOK ───────────────────────────────────

    public function flutterwave(Request $request)
    {
        // Verify webhook signature
        $secretHash = config('services.flutterwave.secret_hash');
        $signature  = $request->header('verif-hash');

        if ($signature !== $secretHash) {
            Log::warning('Invalid Flutterwave webhook signature');
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = $request->input('event');
        $data  = $request->input('data');

        Log::info("Flutterwave webhook received: {$event}");

        match($event) {
            'charge.completed' => $this->handleFlutterwaveSuccess($data),
            default            => null,
        };

        return response()->json(['message' => 'Webhook received'], 200);
    }

    private function handleFlutterwaveSuccess(array $data): void
    {
        if ($data['status'] !== 'successful') return;

        $reference = $data['tx_ref'];
        $amount    = $data['amount'];

        // Find payment record
        $payment = Payment::where('reference', $reference)
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            // Check wallet topup
            $walletTransaction = WalletTransaction::where('reference', $reference)
                ->where('status', 'pending')
                ->first();

            if ($walletTransaction) {
                $this->processWalletTopUp($walletTransaction, $amount);
                return;
            }

            Log::warning("Flutterwave webhook: Payment not found for {$reference}");
            return;
        }

        // Update payment
        $payment->update([
            'status'            => 'success',
            'gateway_reference' => $data['id'],
            'gateway_response'  => $data,
        ]);

        // Process order payment
        $this->processOrderPayment($payment, $amount);
    }

    // ── SHARED HELPERS ────────────────────────────────────────

    private function processOrderPayment(Payment $payment, float $amount): void
    {
        $order         = $payment->order;
        $user          = $payment->user;
        $distributor   = Distributor::where('user_id', $user->id)->first();

        if (!$order) {
            Log::warning("Webhook: Order not found for payment {$payment->reference}");
            return;
        }

        $newAmountPaid = $order->amount_paid + $amount;
        $paymentStatus = $newAmountPaid >= $order->total_amount ? 'paid' : 'partial';

        $order->update([
            'amount_paid'    => $newAmountPaid,
            'payment_status' => $paymentStatus,
            'status'         => $paymentStatus === 'paid' ? 'confirmed' : $order->status,
        ]);

        // Notify distributor
        NotificationService::paymentConfirmed(
            $user->id,
            $order->order_number,
            number_format($amount, 2)
        );

        // Send SMS
        SMSService::paymentConfirmed(
            $user->phone,
            $order->order_number,
            number_format($amount, 2)
        );

        // Send Email
        if ($distributor) {
            EmailService::paymentConfirmed(
                $distributor,
                $order->order_number,
                number_format($amount, 2)
            );
        }

        // Notify sales manager
        NotificationService::sendToRole(
            'sales_manager',
            'Payment Received',
            "Payment of ₦" . number_format($amount, 2) . " received for order {$order->order_number} via {$payment->gateway}.",
            'payment'
        );

        Log::info("Payment processed for order {$order->order_number}: ₦{$amount}");
    }

    private function processWalletTopUp(
        WalletTransaction $transaction,
        float $amount
    ): void {
        $distributor = $transaction->distributor;

        // Credit wallet
        $balanceBefore = $distributor->wallet_balance;
        $balanceAfter  = $balanceBefore + $amount;

        $distributor->update(['wallet_balance' => $balanceAfter]);

        $transaction->update([
            'status'         => 'success',
            'balance_before' => $balanceBefore,
            'balance_after'  => $balanceAfter,
        ]);

        // Notify
        NotificationService::send(
            $distributor->user_id,
            'Wallet Topped Up',
            '₦' . number_format($amount, 2) . ' has been added to your wallet. New balance: ₦' . number_format($balanceAfter, 2),
            'wallet',
            null,
            null,
            true,
            'wallet_topup',
            ['amount' => $amount, 'balance' => $balanceAfter]
        );

        SMSService::send(
            $distributor->user->phone,
            "Amber Plastics: Your wallet has been topped up with ₦" . number_format($amount, 2) . ". New balance: ₦" . number_format($balanceAfter, 2)
        );

        Log::info("Wallet topped up for {$distributor->business_name}: ₦{$amount}");
    }
}