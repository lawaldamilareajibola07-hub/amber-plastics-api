<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    // ── DEMAND FORECASTING ─────────────────────────────────────

    public function demandForecast()
    {
        // Get last 3 months order data per product
        $products = Product::with('category')
            ->where('is_active', true)
            ->get();

        $forecast = $products->map(function ($product) {
            // Get monthly order quantities for last 6 months
            $monthlyData = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $qty   = OrderItem::where('product_id', $product->id)
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->sum('quantity');

                $monthlyData[] = [
                    'month'    => $month->format('M Y'),
                    'quantity' => (int) $qty,
                ];
            }

            // Calculate average monthly demand
            $quantities     = array_column($monthlyData, 'quantity');
            $avgMonthly     = count($quantities) > 0 ? array_sum($quantities) / count($quantities) : 0;

            // Simple trend — compare last month vs 3 months ago
            $lastMonth      = $quantities[5] ?? 0;
            $threeMonthsAgo = $quantities[2] ?? 0;
            $trend          = $lastMonth > $threeMonthsAgo ? 'increasing' : ($lastMonth < $threeMonthsAgo ? 'decreasing' : 'stable');

            // Forecast next month (average + trend adjustment)
            $trendAdjustment = match($trend) {
                'increasing' => 1.1,
                'decreasing' => 0.9,
                default      => 1.0,
            };

            $forecastNextMonth = (int) round($avgMonthly * $trendAdjustment);

            // Check if stock is sufficient for forecast
            $stockSufficient = $product->stock_quantity >= $forecastNextMonth;

            return [
                'product_id'          => $product->id,
                'product_name'        => $product->name,
                'category'            => $product->category->name,
                'sku'                 => $product->sku,
                'current_stock'       => $product->stock_quantity,
                'avg_monthly_demand'  => (int) round($avgMonthly),
                'forecast_next_month' => $forecastNextMonth,
                'trend'               => $trend,
                'stock_sufficient'    => $stockSufficient,
                'stock_gap'           => $stockSufficient ? 0 : $forecastNextMonth - $product->stock_quantity,
                'monthly_history'     => $monthlyData,
            ];
        });

        // Sort by stock gap descending (most urgent first)
        $sorted = $forecast->sortByDesc('stock_gap')->values();

        return response()->json([
            'success'         => true,
            'forecast_period' => 'Next Month — ' . now()->addMonth()->format('F Y'),
            'generated_at'    => now()->format('M d, Y H:i'),
            'data'            => $sorted,
            'summary'         => [
                'total_products'        => $forecast->count(),
                'insufficient_stock'    => $forecast->where('stock_sufficient', false)->count(),
                'increasing_demand'     => $forecast->where('trend', 'increasing')->count(),
                'decreasing_demand'     => $forecast->where('trend', 'decreasing')->count(),
                'stable_demand'         => $forecast->where('trend', 'stable')->count(),
            ],
        ]);
    }

    // Raw material demand forecast
    public function rawMaterialForecast()
    {
        $materials = RawMaterial::all();

        $forecast = $materials->map(function ($material) {
            // Estimate based on current production requests
            $avgMonthlyUsage = DB::table('purchase_order_items')
                ->where('raw_material_id', $material->id)
                ->whereDate('created_at', '>=', now()->subMonths(3))
                ->avg('quantity') ?? 0;

            $forecastNextMonth = (int) round($avgMonthlyUsage);
            $stockSufficient   = $material->quantity_in_stock >= $forecastNextMonth;

            return [
                'material_id'          => $material->id,
                'material_name'        => $material->name,
                'code'                 => $material->code,
                'unit'                 => $material->unit,
                'current_stock'        => $material->quantity_in_stock,
                'avg_monthly_usage'    => $avgMonthlyUsage,
                'forecast_next_month'  => $forecastNextMonth,
                'stock_sufficient'     => $stockSufficient,
                'stock_gap'            => $stockSufficient ? 0 : $forecastNextMonth - $material->quantity_in_stock,
                'status'               => $material->status,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $forecast->sortByDesc('stock_gap')->values(),
        ]);
    }

    // ── DISTRIBUTOR HEATMAP ────────────────────────────────────

    public function distributorHeatmap()
    {
        // Group distributors by state with counts and revenue
        $heatmapData = Distributor::select(
            'state',
            DB::raw('COUNT(*) as distributor_count'),
            DB::raw('SUM(total_orders) as total_orders'),
            DB::raw('SUM(total_spent) as total_revenue'),
            DB::raw('AVG(total_spent) as avg_spent_per_distributor')
        )
        ->whereHas('user', function ($q) {
            $q->where('status', 'active');
        })
        ->groupBy('state')
        ->orderBy('total_revenue', 'desc')
        ->get();

        // Nigerian states coordinates for map rendering
        $stateCoordinates = [
            'Lagos'         => ['lat' => 6.5244,  'lng' => 3.3792],
            'Abuja'         => ['lat' => 9.0579,  'lng' => 7.4951],
            'Kano'          => ['lat' => 12.0022, 'lng' => 8.5920],
            'Rivers'        => ['lat' => 4.8156,  'lng' => 7.0498],
            'Oyo'           => ['lat' => 7.3776,  'lng' => 3.9470],
            'Anambra'       => ['lat' => 6.2107,  'lng' => 7.0688],
            'Delta'         => ['lat' => 5.7040,  'lng' => 5.9339],
            'Kaduna'        => ['lat' => 10.5105, 'lng' => 7.4165],
            'Enugu'         => ['lat' => 6.4584,  'lng' => 7.5464],
            'Ogun'          => ['lat' => 6.9980,  'lng' => 3.4737],
            'Imo'           => ['lat' => 5.4920,  'lng' => 7.0260],
            'Kwara'         => ['lat' => 8.4966,  'lng' => 4.5426],
            'Ondo'          => ['lat' => 7.2508,  'lng' => 5.1950],
            'Cross River'   => ['lat' => 5.8702,  'lng' => 8.5988],
            'Edo'           => ['lat' => 6.3350,  'lng' => 5.6037],
            'Akwa Ibom'     => ['lat' => 5.0077,  'lng' => 7.8536],
            'Bayelsa'       => ['lat' => 4.7719,  'lng' => 6.0699],
            'Adamawa'       => ['lat' => 9.3265,  'lng' => 12.3984],
            'Borno'         => ['lat' => 11.8333, 'lng' => 13.1500],
            'Plateau'       => ['lat' => 9.2182,  'lng' => 9.5179],
            'Niger'         => ['lat' => 9.9309,  'lng' => 5.5983],
            'Sokoto'        => ['lat' => 13.0059, 'lng' => 5.2476],
            'Kebbi'         => ['lat' => 12.4539, 'lng' => 4.1975],
            'Zamfara'       => ['lat' => 12.1704, 'lng' => 6.6624],
            'Katsina'       => ['lat' => 12.9889, 'lng' => 7.6006],
            'Jigawa'        => ['lat' => 12.2280, 'lng' => 9.5616],
            'Bauchi'        => ['lat' => 10.3158, 'lng' => 9.8442],
            'Gombe'         => ['lat' => 10.2791, 'lng' => 11.1670],
            'Yobe'          => ['lat' => 12.2939, 'lng' => 11.4390],
            'Taraba'        => ['lat' => 7.9994,  'lng' => 10.7739],
            'Benue'         => ['lat' => 7.3369,  'lng' => 8.7400],
            'Kogi'          => ['lat' => 7.7337,  'lng' => 6.6906],
            'Nassarawa'     => ['lat' => 8.4966,  'lng' => 8.5279],
            'Ekiti'         => ['lat' => 7.7190,  'lng' => 5.3110],
            'Osun'          => ['lat' => 7.5629,  'lng' => 4.5200],
            'Abia'          => ['lat' => 5.4527,  'lng' => 7.5248],
            'Ebonyi'        => ['lat' => 6.2649,  'lng' => 8.0137],
        ];

        // Add coordinates to heatmap data
        $enrichedData = $heatmapData->map(function ($item) use ($stateCoordinates) {
            $coords = $stateCoordinates[$item->state] ?? ['lat' => 9.0820, 'lng' => 8.6753];
            return [
                'state'                       => $item->state,
                'lat'                         => $coords['lat'],
                'lng'                         => $coords['lng'],
                'distributor_count'           => (int) $item->distributor_count,
                'total_orders'                => (int) $item->total_orders,
                'total_revenue'               => number_format($item->total_revenue, 2),
                'avg_spent_per_distributor'   => number_format($item->avg_spent_per_distributor, 2),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $enrichedData,
            'summary' => [
                'total_states_covered'    => $heatmapData->count(),
                'top_state'               => $heatmapData->first()->state ?? 'N/A',
                'total_active_distributors' => Distributor::whereHas('user', fn($q) => $q->where('status', 'active'))->count(),
            ],
        ]);
    }

    // ── COHORT ANALYSIS ────────────────────────────────────────

    public function cohortAnalysis()
    {
        $cohorts = [];

        // Group distributors by signup month for last 12 months
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);

            $distributors = Distributor::whereHas('user', function ($q) use ($month) {
                $q->whereYear('created_at', $month->year)
                  ->whereMonth('created_at', $month->month);
            })->get();

            if ($distributors->isEmpty()) continue;

            $totalSignups  = $distributors->count();
            $activeNow     = $distributors->filter(function ($d) {
                return $d->user->status === 'active' && $d->total_orders > 0;
            })->count();

            $retentionRate = $totalSignups > 0
                ? round(($activeNow / $totalSignups) * 100, 1)
                : 0;

            $cohorts[] = [
                'cohort'         => $month->format('M Y'),
                'total_signups'  => $totalSignups,
                'active_now'     => $activeNow,
                'churned'        => $totalSignups - $activeNow,
                'retention_rate' => $retentionRate,
                'avg_orders'     => $distributors->avg('total_orders'),
                'avg_spent'      => number_format($distributors->avg('total_spent'), 2),
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => $cohorts,
        ]);
    }

    // ── MACHINE & EQUIPMENT TRACKING ──────────────────────────

    public function machineUtilization()
    {
        // Get production data grouped by machine
        $machines = DB::table('production_requests')
            ->select(
                'batch_number',
                DB::raw('COUNT(*) as total_runs'),
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('COUNT(CASE WHEN quality_check = "passed" THEN 1 END) as passed'),
                DB::raw('COUNT(CASE WHEN quality_check = "failed" THEN 1 END) as failed'),
                DB::raw('MAX(completed_at) as last_used')
            )
            ->whereNotNull('batch_number')
            ->groupBy('batch_number')
            ->orderBy('total_runs', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $machines,
        ]);
    }

    // ── WASTE & SCRAP TRACKING ─────────────────────────────────

    public function wasteReport()
    {
        // For now get from production notes
        // In the future a dedicated waste log table can be added
        $productionData = DB::table('production_requests')
            ->select(
                DB::raw('DATE_FORMAT(completed_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as total_runs'),
                DB::raw('SUM(quantity) as total_produced'),
                DB::raw('COUNT(CASE WHEN quality_check = "failed" THEN 1 END) as failed_runs')
            )
            ->whereNotNull('completed_at')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->take(12)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $productionData,
            'summary' => [
                'total_production_runs' => DB::table('production_requests')->whereNotNull('completed_at')->count(),
                'failed_quality_checks' => DB::table('production_requests')->where('quality_check', 'failed')->count(),
                'pass_rate'             => DB::table('production_requests')->whereNotNull('quality_check')->count() > 0
                    ? round((DB::table('production_requests')->where('quality_check', 'passed')->count() / DB::table('production_requests')->whereNotNull('quality_check')->count()) * 100, 1)
                    : 0,
            ],
        ]);
    }

    // ── PLATFORM HEALTH ────────────────────────────────────────

    public function platformHealth()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'database'    => [
                    'status'        => 'healthy',
                    'total_records' => [
                        'users'         => DB::table('users')->count(),
                        'distributors'  => DB::table('distributors')->count(),
                        'orders'        => DB::table('orders')->count(),
                        'products'      => DB::table('products')->count(),
                        'payments'      => DB::table('payments')->count(),
                        'notifications' => DB::table('notifications')->count(),
                        'chat_messages' => DB::table('chat_messages')->count(),
                        'activity_logs' => DB::table('activity_logs')->count(),
                    ],
                ],
                'activity'    => [
                    'orders_today'          => Order::whereDate('created_at', today())->count(),
                    'new_distributors_today'=> DB::table('users')->where('account_type', 'distributor')->whereDate('created_at', today())->count(),
                    'active_sessions'       => DB::table('personal_access_tokens')->where('updated_at', '>=', now()->subHours(1))->count(),
                    'unread_chats'          => DB::table('chat_conversations')->where('unread_count_support', '>', 0)->count(),
                    'pending_disputes'      => DB::table('disputes')->where('status', 'pending')->count(),
                    'pending_approvals'     => DB::table('users')->where('status', 'pending')->where('account_type', 'distributor')->count(),
                ],
                'server'      => [
                    'php_version'    => PHP_VERSION,
                    'laravel_version'=> app()->version(),
                    'environment'    => config('app.env'),
                    'debug_mode'     => config('app.debug'),
                    'timezone'       => config('app.timezone'),
                    'timestamp'      => now()->toISOString(),
                ],
            ],
        ]);
    }
}