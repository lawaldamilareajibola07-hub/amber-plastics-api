<?php

namespace App\Services;

use App\Models\Distributor;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class WalletService
{
    // Credit wallet
    public static function credit(
        Distributor $distributor,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null
    ): WalletTransaction {
        return DB::transaction(function () use (
            $distributor,
            $amount,
            $description,
            $referenceType,
            $referenceId
        ) {
            $balanceBefore = $distributor->wallet_balance;
            $balanceAfter  = $balanceBefore + $amount;

            $distributor->update(['wallet_balance' => $balanceAfter]);

            return WalletTransaction::create([
                'distributor_id'  => $distributor->id,
                'type'            => 'credit',
                'amount'          => $amount,
                'balance_before'  => $balanceBefore,
                'balance_after'   => $balanceAfter,
                'description'     => $description,
                'status'          => 'success',
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
            ]);
        });
    }

    // Debit wallet
    public static function debit(
        Distributor $distributor,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null
    ): WalletTransaction {
        return DB::transaction(function () use (
            $distributor,
            $amount,
            $description,
            $referenceType,
            $referenceId
        ) {
            if ($distributor->wallet_balance < $amount) {
                throw new \Exception('Insufficient wallet balance.');
            }

            $balanceBefore = $distributor->wallet_balance;
            $balanceAfter  = $balanceBefore - $amount;

            $distributor->update(['wallet_balance' => $balanceAfter]);

            return WalletTransaction::create([
                'distributor_id'  => $distributor->id,
                'type'            => 'debit',
                'amount'          => $amount,
                'balance_before'  => $balanceBefore,
                'balance_after'   => $balanceAfter,
                'description'     => $description,
                'status'          => 'success',
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
            ]);
        });
    }
}