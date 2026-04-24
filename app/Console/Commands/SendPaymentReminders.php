<?php

namespace App\Console\Commands;

use App\Models\CreditTransaction;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendPaymentReminders extends Command
{
    protected $signature   = 'payments:send-reminders';
    protected $description = 'Send payment reminders for unpaid and overdue orders';

    public function handle()
    {
        $this->info('Sending payment reminders...');
        $sent = 0;

        // ── 1. Orders unpaid for 7 days ───────────────────────
        $sevenDaysUnpaid = Order::where('payment_status', 'unpaid')
            ->where('status', '!=', 'cancelled')
            ->whereDate('created_at', now()->subDays(7)->toDateString())
            ->with('distributor.user')
            ->get();

        foreach ($sevenDaysUnpaid as $order) {
            NotificationService::send(
                $order->user_id,
                'Payment Reminder',
                "Your order {$order->order_number} of ₦" . number_format($order->total_amount, 2) . " is unpaid. Please make payment to avoid order cancellation.",
                'payment_reminder',
                'order',
                $order->order_number
            );
            $sent++;
        }

        // ── 2. Orders unpaid for 14 days (urgent) ─────────────
        $fourteenDaysUnpaid = Order::where('payment_status', 'unpaid')
            ->where('status', '!=', 'cancelled')
            ->whereDate('created_at', now()->subDays(14)->toDateString())
            ->with('distributor.user')
            ->get();

        foreach ($fourteenDaysUnpaid as $order) {
            NotificationService::send(
                $order->user_id,
                'URGENT: Payment Overdue',
                "Your order {$order->order_number} payment is overdue. Please pay ₦" . number_format($order->total_amount, 2) . " immediately or contact our team.",
                'payment_reminder_urgent',
                'order',
                $order->order_number
            );

            // Also notify sales manager
            NotificationService::sendToRole(
                'sales_manager',
                'Overdue Payment Alert',
                "Order {$order->order_number} from {$order->distributor->business_name} is 14 days overdue. Total: ₦" . number_format($order->total_amount, 2),
                'payment_overdue'
            );
            $sent++;
        }

        // ── 3. Credit due in 7 days ────────────────────────────
        $creditDueSoon = CreditTransaction::where('status', 'active')
            ->where('type', 'credit_used')
            ->whereDate('due_date', now()->addDays(7)->toDateString())
            ->with('distributor.user')
            ->get();

        foreach ($creditDueSoon as $transaction) {
            NotificationService::send(
                $transaction->distributor->user_id,
                'Credit Payment Due Soon',
                "Your credit payment of ₦" . number_format($transaction->amount, 2) . " is due on " . $transaction->due_date->format('M d, Y') . ". Please ensure timely payment to maintain your credit score.",
                'credit_reminder',
                'credit_transaction',
                $transaction->reference
            );
            $sent++;
        }

        // ── 4. Overdue credits ────────────────────────────────
        $overdueCredits = CreditTransaction::where('status', 'active')
            ->where('type', 'credit_used')
            ->where('due_date', '<', now())
            ->with('distributor.user')
            ->get();

        foreach ($overdueCredits as $transaction) {
            // Mark as overdue
            $transaction->update(['status' => 'overdue']);

            NotificationService::send(
                $transaction->distributor->user_id,
                'Credit Payment Overdue',
                "Your credit payment of ₦" . number_format($transaction->amount, 2) . " was due on " . $transaction->due_date->format('M d, Y') . " and is now overdue. This affects your credit score.",
                'credit_overdue'
            );

            // Notify accountant
            NotificationService::sendToRole(
                'accountant',
                'Credit Overdue',
                "{$transaction->distributor->business_name} has an overdue credit of ₦" . number_format($transaction->amount, 2) . ".",
                'credit_overdue'
            );
            $sent++;
        }

        $this->info("✅ Payment reminders sent. {$sent} notification(s) dispatched.");
        return Command::SUCCESS;
    }
}