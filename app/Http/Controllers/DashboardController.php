<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Display the dashboard statistics.
     */
    public function index(Request $request)
    {
        $year = $request->query('year', date('Y'));
        $month = $request->query('month', 'all'); // Expects 1-12 or 'all'

        // Base query for paid orders in the selected year
        $query = Order::where('payment_status', 'paid')
            ->whereYear('created_at', $year);

        // Filter by month if specified and not 'all'
        if ($month && $month !== 'all') {
            $query->whereMonth('created_at', $month);
        }

        // 1. Total Revenue
        $totalRevenue = floatval($query->sum('total_price'));

        // 2. Total Transactions
        $totalTransactions = $query->count();

        // 3. Average Order Value (AOV)
        $avgOrderValue = $totalTransactions > 0 ? floatval($totalRevenue / $totalTransactions) : 0;

        // 4. Total Items Sold
        $orderIds = $query->pluck('id');
        $totalItemsSold = OrderItem::whereIn('order_id', $orderIds)->sum('quantity');

        // 5. Estimated Net Profit (F&B margin is estimated around 70% of gross revenue)
        $estimatedProfit = $totalRevenue * 0.70;

        // 6. Payment Method Breakdown
        $paymentMethodsQuery = Order::where('payment_status', 'paid')
            ->whereYear('created_at', $year);
        if ($month && $month !== 'all') {
            $paymentMethodsQuery->whereMonth('created_at', $month);
        }
        $paymentMethods = $paymentMethodsQuery->select('payment_method', DB::raw('SUM(total_price) as total_amount'), DB::raw('COUNT(*) as total_count'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $cashSales = floatval($paymentMethods->get('cash')->total_amount ?? 0);
        $cashCount = intval($paymentMethods->get('cash')->total_count ?? 0);
        $qrisSales = floatval($paymentMethods->get('xendit_qris')->total_amount ?? 0);
        $qrisCount = intval($paymentMethods->get('xendit_qris')->total_count ?? 0);

        // 7. Order Type Breakdown (dine_in vs takeaway)
        $orderTypesQuery = Order::where('payment_status', 'paid')
            ->whereYear('created_at', $year);
        if ($month && $month !== 'all') {
            $orderTypesQuery->whereMonth('created_at', $month);
        }
        $orderTypes = $orderTypesQuery->select('order_type', DB::raw('SUM(total_price) as total_amount'), DB::raw('COUNT(*) as total_count'))
            ->groupBy('order_type')
            ->get()
            ->keyBy('order_type');

        $dineInSales = floatval($orderTypes->get('dine_in')->total_amount ?? 0);
        $dineInCount = intval($orderTypes->get('dine_in')->total_count ?? 0);
        $takeawaySales = floatval($orderTypes->get('takeaway')->total_amount ?? 0);
        $takeawayCount = intval($orderTypes->get('takeaway')->total_count ?? 0);

        // 8. Order Method Breakdown (cashier vs self_order)
        $orderMethodsQuery = Order::where('payment_status', 'paid')
            ->whereYear('created_at', $year);
        if ($month && $month !== 'all') {
            $orderMethodsQuery->whereMonth('created_at', $month);
        }
        $orderMethods = $orderMethodsQuery->select('order_method', DB::raw('COUNT(*) as total_count'))
            ->groupBy('order_method')
            ->get()
            ->keyBy('order_method');
        
        $cashierCount = intval($orderMethods->get('cashier')->total_count ?? 0);
        $selfOrderCount = intval($orderMethods->get('self_order')->total_count ?? 0);

        // 9. Sales Trend Data
        $trendData = [];
        if ($month && $month !== 'all') {
            // Daily Sales trend for the selected month
            $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
            
            $dailyTrend = Order::where('payment_status', 'paid')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->select(DB::raw('DAY(created_at) as day'), DB::raw('SUM(total_price) as total_sales'))
                ->groupBy('day')
                ->get()
                ->keyBy('day');

            for ($i = 1; $i <= $daysInMonth; $i++) {
                $trendData[] = [
                    'label' => strval($i),
                    'value' => floatval($dailyTrend->get($i)->total_sales ?? 0)
                ];
            }
        } else {
            // Monthly Sales trend for the selected year
            $monthlyTrend = Order::where('payment_status', 'paid')
                ->whereYear('created_at', $year)
                ->select(DB::raw('MONTH(created_at) as month'), DB::raw('SUM(total_price) as total_sales'))
                ->groupBy('month')
                ->get()
                ->keyBy('month');

            $monthsList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            foreach ($monthsList as $idx => $name) {
                $monthNum = $idx + 1;
                $trendData[] = [
                    'label' => $name,
                    'value' => floatval($monthlyTrend->get($monthNum)->total_sales ?? 0)
                ];
            }
        }

        // 10. Top 5 Selling Products
        $topProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'paid')
            ->whereYear('orders.created_at', $year);

        if ($month && $month !== 'all') {
            $topProducts->whereMonth('orders.created_at', $month);
        }

        $topProductsData = $topProducts->select(
            'products.id',
            'products.name',
            'products.image',
            DB::raw('SUM(order_items.quantity) as qty_sold'),
            DB::raw('SUM(order_items.subtotal) as total_revenue')
        )
        ->groupBy('products.id', 'products.name', 'products.image')
        ->orderByDesc('qty_sold')
        ->limit(5)
        ->get();

        $topProductsData = $topProductsData->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'image' => $item->image ? Storage::url($item->image) : null,
                'qty_sold' => intval($item->qty_sold),
                'total_revenue' => floatval($item->total_revenue)
            ];
        });

        $statsData = [
            'year' => intval($year),
            'month' => $month,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'estimated_profit' => $estimatedProfit,
                'total_transactions' => $totalTransactions,
                'avg_order_value' => $avgOrderValue,
                'total_items_sold' => intval($totalItemsSold)
            ],
            'breakdown' => [
                'payment' => [
                    'cash' => [
                        'amount' => $cashSales,
                        'count' => $cashCount
                    ],
                    'qris' => [
                        'amount' => $qrisSales,
                        'count' => $qrisCount
                    ]
                ],
                'type' => [
                    'dine_in' => [
                        'amount' => $dineInSales,
                        'count' => $dineInCount
                    ],
                    'takeaway' => [
                        'amount' => $takeawaySales,
                        'count' => $takeawayCount
                    ]
                ],
                'method' => [
                    'cashier' => $cashierCount,
                    'self_order' => $selfOrderCount
                ]
            ],
            'trend' => $trendData,
            'top_products' => $topProductsData
        ];

        if ($request->wantsJson()) {
            return response()->json($statsData);
        }

        return Inertia::render('Dashboard', [
            'statsData' => $statsData,
            'year' => intval($year),
            'month' => $month
        ]);
    }
}
