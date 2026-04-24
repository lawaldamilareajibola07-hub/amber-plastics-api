<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditTransaction;
use App\Models\Distributor;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CreditController extends Controller
{
    // Get all credit transactions
    public function index(Request $request)
    {
        $query = CreditTransaction::with([
            'distributor.user',
            'order',
        ])->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->distributor_id) {
            $query->where('distributor_id', $request->distributor_id);
        }

        $transactions = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $transactions,
        ]);
    }

    // Set credit limit for a distributor
    public function setCreditLimit(Request $request, $distributorId)
    {
        $validator = Validator::make($request->all(), [
            'credit_limit'  => 'required|numeric|min:0',
            'credit_status' => 'required|in:none,active,suspended',
            'notes'         => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $distributor = Distributor::find($distributorId);

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor not found.',
            ], 404);
        }

        $distributor->update([
            'credit_limit'  => $request->credit_limit,
            'credit_status' => $request->credit_status,
        ]);

        // Notify distributor
        NotificationService::send(
            $distributor->user_id,
            'Credit Limit Updated',
            'Your credit limit has been updated to ₦' . number_format($request->credit_limit, 2) . '. Status: ' . $request->credit_status . '.',
            'credit'
        );

        return response()->json([
            'success' => true,
            'message' => 'Credit limit updated successfully.',
            'data'    => [
                'distributor'   => $distributor->business_name,
                'credit_limit'  => number_format($request->credit_limit, 2),
                'credit_status' => $request->credit_status,
            ],
        ]);
    }

    // Get overdue credits
    public function overdue()
    {
        $overdue = CreditTransaction::with(['distributor.user', 'order'])
            ->where('status', 'active')
            ->where('type', 'credit_used')
            ->where('due_date', '<', now())
            ->get();

        // Mark them as overdue
        $overdue->each(function ($transaction) {
            $transaction->update(['status' => 'overdue']);
        });

        return response()->json([
            'success' => true,
            'count'   => $overdue->count(),
            'data'    => $overdue,
        ]);
    }

    // Credit stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_credit_given'    => CreditTransaction::where('type', 'credit_used')->sum('amount'),
                'total_credit_repaid'   => CreditTransaction::where('type', 'credit_repaid')->sum('amount'),
                'total_outstanding'     => Distributor::sum('credit_used'),
                'overdue_count'         => CreditTransaction::where('status', 'overdue')->count(),
                'distributors_on_credit'=> Distributor::where('credit_used', '>', 0)->count(),
            ],
        ]);
    }
}