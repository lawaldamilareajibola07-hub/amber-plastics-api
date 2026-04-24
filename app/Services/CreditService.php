<?php

namespace App\Services;

use App\Models\CreditTransaction;
use App\Models\Distributor;
use Illuminate\Support\Facades\DB;

class CreditService
{
    // Check if distributor can use credit
    public static function canUseCredit(Distributor $distributor): bool
    {
        return in_array($distributor->tier, ['silver', 'gold', 'platinum']) &&
               $distributor->credit_status === 'active' &&
               $distributor->credit_limit > 0;
    }

    // Check if distributor has enough credit
    public static function hasEnoughCredit(
        Distributor $distributor,
        float $amount
    ): bool {
        return $distributor->available_credit >= $amount;
    }

    // Use credit for an order
    public static function useCredit(
        Distributor $distributor,
        float $amount,
        int $orderId,
        int $dueDays = 30
    ): CreditTransaction {
        return DB::transaction(function () use (
            $distributor,
            $amount,
            $orderId,
            $dueDays
        ) {
            $creditUsedBefore = $distributor->credit_used;
            $creditUsedAfter  = $creditUsedBefore + $amount;

            $distributor->update(['credit_used' => $creditUsedAfter]);

            return CreditTransaction::create([
                'distributor_id'     => $distributor->id,
                'order_id'           => $orderId,
                'type'               => 'credit_used',
                'amount'             => $amount,
                'credit_used_before' => $creditUsedBefore,
                'credit_used_after'  => $creditUsedAfter,
                'credit_limit'       => $distributor->credit_limit,
                'due_date'           => now()->addDays($dueDays),
                'status'             => 'active',
            ]);
        });
    }

    // Repay credit
    public static function repayCredit(
        Distributor $distributor,
        float $amount,
        ?int $orderId = null
    ): CreditTransaction {
        return DB::transaction(function () use (
            $distributor,
            $amount,
            $orderId
        ) {
            $creditUsedBefore = $distributor->credit_used;
            $creditUsedAfter  = max(0, $creditUsedBefore - $amount);

            $distributor->update(['credit_used' => $creditUsedAfter]);

            // Mark related credit transactions as repaid
            if ($orderId) {
                CreditTransaction::where('distributor_id', $distributor->id)
                    ->where('order_id', $orderId)
                    ->where('status', 'active')
                    ->update(['status' => 'repaid']);
            }

            return CreditTransaction::create([
                'distributor_id'     => $distributor->id,
                'order_id'           => $orderId,
                'type'               => 'credit_repaid',
                'amount'             => $amount,
                'credit_used_before' => $creditUsedBefore,
                'credit_used_after'  => $creditUsedAfter,
                'credit_limit'       => $distributor->credit_limit,
                'status'             => 'repaid',
            ]);
        });
    }

    // Update credit score
    public static function updateCreditScore(Distributor $distributor): void
    {
        // Calculate score based on payment history
        $totalOrders    = $distributor->total_orders;
        $overdueCount   = CreditTransaction::where('distributor_id', $distributor->id)
            ->where('status', 'overdue')
            ->count();
        $repaidOnTime   = CreditTransaction::where('distributor_id', $distributor->id)
            ->where('status', 'repaid')
            ->count();

        if ($totalOrders === 0) {
            $score = 0;
        } else {
            $score = min(100, ($repaidOnTime * 10) - ($overdueCount * 20));
            $score = max(0, $score);
        }

        $distributor->update(['credit_score' => $score]);
    }
}