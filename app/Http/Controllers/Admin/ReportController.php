<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionRequest;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // ── DASHBOARD OVERVIEW ─────────────────────────────────────

    public function dashboard()
    {
        return response()->json([
            'success' => true,
            'data'    => [

                // Orders
                'orders' => [
                    'total'      => Order::count(),
                    'today'      => Order::whereDate('created_at', today())->count(),
                    'this_week'  => Order::whereBetween('created_at', [
                        now()->startOfWeek(), now()->endOfWeek()
                    ])->count(),
                    'this_month' => Order::whereMonth('created_at', now()->month)->count(),
                    'pending'    => Order::where('status', 'pending')->count(),
                    'dispatched' => Order::where('status', 'dispatched')->count(),
                ],

                // Revenue
                'revenue' => [
                    'total'      => Order::where('payment_status', 'paid')->sum('total_amount'),
                    'today'      => Order::where('payment_status', 'paid')
                                        ->whereDate('created_at', today())
                                        ->sum('total_amount'),
                    'this_week'  => Order::where('payment_status', 'paid')
                                        ->whereBetween('created_at', [
                                            now()->startOfWeek(),
                                            now()->endOfWeek()
                                        ])->sum('total_amount'),
                    'this_month' => Order::where('payment_status', 'paid')
                                        ->whereMonth('created_at', now()->month)
                                        ->sum('total_amount'),
                    'unpaid'     => Order::where('payment_status', 'unpaid')
                                        ->sum('total_amount'),
                ],

                // Distributors
                'distributors' => [
                    'total'    => User::where('account_type', 'distributor')->count(),
                    'active'   => User::where('account_type', 'distributor')
                                      ->where('status', 'active')->count(),
                    'pending'  => User::where('account_type', 'distributor')
                                      ->where('status', 'pending')->count(),
                    'new_this_month' => User::where('account_type', 'distributor')
                                           ->whereMonth('created_at', now()->month)
                                           ->count(),
                ],

                // Products
                'products' => [
                    'total'      => Product::count(),
                    'active'     => Product::where('is_active', true)->count(),
                    'low_stock'  => Product::whereColumn(
                        'stock_quantity', '<=', 'low_stock_threshold'
                    )->count(),
                    'out_of_stock' => Product::where('stock_quantity', 0)->count(),
                ],

                // Production
                'production' => [
                    'pending'            => ProductionRequest::where('status', 'pending')->count(),
                    'in_production'      => ProductionRequest::where('status', 'in_production')->count(),
                    'ready_for_dispatch' => ProductionRequest::where('status', 'ready_for_dispatch')->count(),
                ],

                // Procurement
                'procurement' => [
                    'low_stock_materials' => RawMaterial::whereIn('status', ['low_stock', 'out_of_stock'])->count(),
                    'pending_pos'         => PurchaseOrder::where('status', 'sent')->count(),
                ],
            ],
        ]);
    }

    // ── SALES REPORT ───────────────────────────────────────────

    public function salesReport(Request $request)
    {
        $period = $request->period ?? 'monthly';
        $year   = $request->year ?? now()->year;
        $month  = $request->month ?? now()->month;

        if ($period === 'daily') {
            // Last 30 days
            $data = [];
            for ($i = 29; $i >= 0; $i--) {
                $date    = now()->subDays($i)->format('Y-m-d');
                $data[]  = [
                    'date'     => $date,
                    'orders'   => Order::whereDate('created_at', $date)->count(),
                    'revenue'  => Order::where('payment_status', 'paid')
                                      ->whereDate('created_at', $date)
                                      ->sum('total_amount'),
                ];
            }
        } elseif ($period === 'monthly') {
            // All months of the year
            $data = [];
            for ($m = 1; $m <= 12; $m++) {
                $data[] = [
                    'month'   => date('F', mktime(0, 0, 0, $m, 1)),
                    'orders'  => Order::whereYear('created_at', $year)
                                      ->whereMonth('created_at', $m)
                                      ->count(),
                    'revenue' => Order::where('payment_status', 'paid')
                                      ->whereYear('created_at', $year)
                                      ->whereMonth('created_at', $m)
                                      ->sum('total_amount'),
                ];
            }
        } else {
            // Weekly — last 12 weeks
            $data = [];
            for ($w = 11; $w >= 0; $w--) {
                $start  = now()->subWeeks($w)->startOfWeek();
                $end    = now()->subWeeks($w)->endOfWeek();
                $data[] = [
                    'week'    => 'Week ' . (12 - $w),
                    'from'    => $start->format('M d'),
                    'to'      => $end->format('M d'),
                    'orders'  => Order::whereBetween('created_at', [$start, $end])->count(),
                    'revenue' => Order::where('payment_status', 'paid')
                                      ->whereBetween('created_at', [$start, $end])
                                      ->sum('total_amount'),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'period'  => $period,
            'year'    => $year,
            'data'    => $data,
        ]);
    }

    // ── TOP DISTRIBUTORS ───────────────────────────────────────

    public function topDistributors(Request $request)
    {
        $limit = $request->limit ?? 10;

        $distributors = Distributor::with('user')
            ->orderBy('total_spent', 'desc')
            ->take($limit)
            ->get()
            ->map(function ($d) {
                return [
                    'distributor_id'  => $d->distributor_id,
                    'business_name'   => $d->business_name,
                    'state'           => $d->state,
                    'tier'            => $d->tier,
                    'total_orders'    => $d->total_orders,
                    'total_spent'     => number_format($d->total_spent, 2),
                    'contact'         => $d->user->phone,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $distributors,
        ]);
    }

    // ── TOP PRODUCTS ───────────────────────────────────────────

    public function topProducts(Request $request)
    {
        $limit = $request->limit ?? 10;

        $products = Product::with('category')
            ->orderBy('total_orders', 'desc')
            ->take($limit)
            ->get()
            ->map(function ($p) {
                return [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'category'      => $p->category->name,
                    'sku'           => $p->sku,
                    'total_orders'  => $p->total_orders,
                    'total_revenue' => number_format($p->total_revenue, 2),
                    'stock'         => $p->stock_quantity,
                    'is_low_stock'  => $p->isLowStock(),
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }

    // ── ORDERS BY STATE ────────────────────────────────────────

    public function ordersByState()
    {
        $data = Order::selectRaw('delivery_state, COUNT(*) as total_orders, SUM(total_amount) as total_revenue')
            ->whereNotNull('delivery_state')
            ->groupBy('delivery_state')
            ->orderBy('total_orders', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // ── PAYMENT REPORT ─────────────────────────────────────────

    public function paymentReport()
    {
        $data = [
            'by_method' => Order::selectRaw('payment_method, COUNT(*) as count, SUM(total_amount) as total')
                ->groupBy('payment_method')
                ->get(),
            'by_status' => Order::selectRaw('payment_status, COUNT(*) as count, SUM(total_amount) as total')
                ->groupBy('payment_status')
                ->get(),
            'outstanding_credit' => Distributor::where('credit_used', '>', 0)
                ->with('user')
                ->get()
                ->map(function ($d) {
                    return [
                        'distributor_id' => $d->distributor_id,
                        'business_name'  => $d->business_name,
                        'credit_used'    => number_format($d->credit_used, 2),
                        'credit_limit'   => number_format($d->credit_limit, 2),
                        'phone'          => $d->user->phone,
                    ];
                }),
        ];

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // ── PRODUCTION REPORT ──────────────────────────────────────

    public function productionReport()
    {
        $data = [
            'by_status' => ProductionRequest::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get(),
            'by_priority' => ProductionRequest::selectRaw('priority, COUNT(*) as count')
                ->groupBy('priority')
                ->get(),
            'completion_rate' => [
                'total'     => ProductionRequest::count(),
                'completed' => ProductionRequest::where('status', 'completed')->count(),
                'rate'      => ProductionRequest::count() > 0
                    ? round((ProductionRequest::where('status', 'completed')->count() / ProductionRequest::count()) * 100, 1)
                    : 0,
            ],
        ];

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // ── STOCK REPORT ───────────────────────────────────────────

    public function stockReport()
    {
        $data = [
            'finished_goods' => [
                'total_products'   => Product::count(),
                'in_stock'         => Product::where('stock_quantity', '>', 0)->count(),
                'low_stock'        => Product::whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
                'out_of_stock'     => Product::where('stock_quantity', 0)->count(),
                'low_stock_items'  => Product::with('category')
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                    ->get(['id', 'name', 'stock_quantity', 'low_stock_threshold', 'category_id']),
            ],
            'raw_materials' => [
                'total'        => RawMaterial::count(),
                'available'    => RawMaterial::where('status', 'available')->count(),
                'low_stock'    => RawMaterial::where('status', 'low_stock')->count(),
                'out_of_stock' => RawMaterial::where('status', 'out_of_stock')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}