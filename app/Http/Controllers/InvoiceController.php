<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Distributor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Shared company details used across all PDF documents.
     */
    private function companyDetails(): array
    {
        return [
            'name'    => 'Amber Plastics Ltd',
            'address' => '14 Industrial Layout, Gberigbe Ikorodu, Lagos, Nigeria',
            'phone'   => '+234 801 234 5678',
            'email'   => 'sales@amberplastics.ng',
            'website' => 'www.amberplastics.ng',
            'rc'      => 'RC 1234567',
        ];
    }

    /**
     * Generate invoice PDF for an order.
     * Route: GET /api/v1/invoices/{orderNumber}
     */
    public function generateInvoice(Request $request, $orderNumber)
    {
        $user  = $request->user();
        $query = Order::with([
            'items.product',
            'distributor.user',
        ]);

        // Distributors can only access their own invoices
        if ($user->isDistributor()) {
            $query->where('user_id', $user->id);
        }

        $order = $query->where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $data = [
            'order'        => $order,
            'distributor'  => $order->distributor,
            'company'      => $this->companyDetails(),
            'generated_at' => now()->format('M d, Y H:i'),
            'is_proforma'  => false,
        ];

        $pdf = Pdf::loadView('invoices.order', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download("Invoice-{$orderNumber}.pdf");
    }

    /**
     * Generate proforma invoice PDF for an order.
     * Route: GET /api/v1/invoices/{orderNumber}/proforma
     */
    public function generateProforma(Request $request, $orderNumber)
    {
        $user  = $request->user();
        $query = Order::with([
            'items.product',
            'distributor.user',
        ]);

        // Distributors can only access their own proforma
        if ($user->isDistributor()) {
            $query->where('user_id', $user->id);
        }

        $order = $query->where('order_number', $orderNumber)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $data = [
            'order'        => $order,
            'distributor'  => $order->distributor,
            'company'      => $this->companyDetails(),
            'generated_at' => now()->format('M d, Y H:i'),
            'is_proforma'  => true,
        ];

        $pdf = Pdf::loadView('invoices.order', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download("Proforma-{$orderNumber}.pdf");
    }

    /**
     * Generate statement of account PDF for the authenticated distributor.
     * Route: GET /api/v1/invoices/statement
     */
    public function generateStatement(Request $request)
    {
        $user        = $request->user();
        $distributor = $user->distributor;

        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Distributor profile not found.',
            ], 404);
        }

        $query = Order::with('items')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc');

        // Optional date range filtering
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $orders = $query->get();

        $data = [
            'distributor'  => $distributor,
            'orders'       => $orders,
            'company'      => $this->companyDetails(),
            'summary'      => [
                'total_orders'  => $orders->count(),
                'total_value'   => $orders->sum('total_amount'),
                'total_paid'    => $orders->sum('amount_paid'),
                'total_balance' => $orders->sum('total_amount') - $orders->sum('amount_paid'),
            ],
            'generated_at' => now()->format('M d, Y H:i'),
            'from_date'    => $request->from_date ?? 'All time',
            'to_date'      => $request->to_date   ?? now()->format('M d, Y'),
        ];

        $pdf = Pdf::loadView('invoices.statement', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download("Statement-{$distributor->distributor_id}.pdf");
    }
}