<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    public function index()
    {
        $now = now();
        $summary = Cache::remember('admin.dashboard.overview.v1', $now->copy()->addMinutes(5), function () use ($now) {
            $today = $now->copy()->startOfDay();
            $tomorrow = $today->copy()->addDay();
            $yesterday = $today->copy()->subDay();
            $monthStart = $now->copy()->startOfMonth();
            $nextMonthStart = $monthStart->copy()->addMonth();
            $previousMonthStart = $monthStart->copy()->subMonth();
            $weekStart = $now->copy()->startOfWeek();
            $nextWeekStart = $weekStart->copy()->addWeek();
            $chartStart = $today->copy()->subDays(13);

            $orders = Order::query()
                ->selectRaw('COUNT(*) AS lifetime_orders')
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? THEN total ELSE 0 END), 0) AS lifetime_revenue',
                    ['delivered']
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) AS revenue_this_month',
                    ['delivered', $monthStart, $nextMonthStart]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) AS revenue_previous_month',
                    ['delivered', $previousMonthStart, $monthStart]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) AS revenue_this_week',
                    ['delivered', $weekStart, $nextWeekStart]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? AND created_at >= ? AND created_at < ? THEN total ELSE 0 END), 0) AS revenue_today',
                    ['delivered', $today, $tomorrow]
                )
                ->selectRaw(
                    'SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS orders_today',
                    [$today, $tomorrow]
                )
                ->selectRaw(
                    'SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS orders_yesterday',
                    [$yesterday, $today]
                )
                ->selectRaw(
                    'SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END) AS pending_orders',
                    ['pending']
                )
                ->selectRaw(
                    'SUM(CASE WHEN order_status IN (?, ?, ?) THEN 1 ELSE 0 END) AS pending_deliveries',
                    ['confirmed', 'out_for_delivery', 'schedule']
                )
                ->selectRaw(
                    'COALESCE(AVG(CASE WHEN order_status = ? THEN total END), 0) AS average_order_value',
                    ['delivered']
                )
                ->selectRaw(
                    'SUM(CASE WHEN order_status IN (?, ?) THEN 1 ELSE 0 END) AS failed_or_returned_orders',
                    ['failed', 'returned']
                )
                ->first();

            $dailyOrders = Order::query()
                ->selectRaw('DATE(created_at) AS order_date')
                ->selectRaw('COUNT(*) AS order_count')
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN order_status = ? THEN total ELSE 0 END), 0) AS revenue',
                    ['delivered']
                )
                ->where('created_at', '>=', $chartStart)
                ->where('created_at', '<', $tomorrow)
                ->groupByRaw('DATE(created_at)')
                ->orderBy('order_date')
                ->get()
                ->keyBy('order_date');

            $chart = ['labels' => [], 'orders' => [], 'revenue' => []];
            for ($day = $chartStart->copy(); $day < $tomorrow; $day->addDay()) {
                $date = $day->toDateString();
                $chart['labels'][] = $day->format('M j');
                $chart['orders'][] = (int) ($dailyOrders->get($date)->order_count ?? 0);
                $chart['revenue'][] = (float) ($dailyOrders->get($date)->revenue ?? 0);
            }

            $baseStockAlerts = Product::query()
                ->where('status', 'active')
                ->whereDoesntHave('variations')
                ->whereNotNull('stock')
                ->where('stock', '<=', self::LOW_STOCK_THRESHOLD);
            $baseLowStockCount = (clone $baseStockAlerts)->count();
            $baseOutOfStockCount = (clone $baseStockAlerts)->where('stock', '<=', 0)->count();
            $baseStockList = (clone $baseStockAlerts)
                ->orderBy('stock')
                ->limit(8)
                ->get(['id', 'name', 'sku', 'stock'])
                ->map(fn (Product $product) => [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'stock' => (int) $product->stock,
                    'url' => route('admin.product.edit', $product->id),
                ]);

            $lowStockVariationCount = DB::table('product_variations')
                ->join('products', 'products.id', '=', 'product_variations.product_id')
                ->where('products.status', 'active')
                ->whereNull('products.deleted_at')
                ->whereRaw('CAST(product_variations.stock AS DECIMAL(10, 2)) <= ?', [self::LOW_STOCK_THRESHOLD])
                ->count();
            $outOfStockVariationCount = DB::table('product_variations')
                ->join('products', 'products.id', '=', 'product_variations.product_id')
                ->where('products.status', 'active')
                ->whereNull('products.deleted_at')
                ->whereRaw('CAST(product_variations.stock AS DECIMAL(10, 2)) <= 0')
                ->count();
            $variationStockList = DB::table('product_variations')
                ->join('products', 'products.id', '=', 'product_variations.product_id')
                ->where('products.status', 'active')
                ->whereNull('products.deleted_at')
                ->whereRaw('CAST(product_variations.stock AS DECIMAL(10, 2)) <= ?', [self::LOW_STOCK_THRESHOLD])
                ->orderByRaw('CAST(product_variations.stock AS DECIMAL(10, 2))')
                ->limit(8)
                ->get([
                    'products.name',
                    'product_variations.sku',
                    'product_variations.stock',
                    'products.id AS product_id',
                ])
                ->map(fn ($variation) => [
                    'name' => $variation->name,
                    'sku' => $variation->sku,
                    'stock' => (int) $variation->stock,
                    'url' => route('admin.product.edit', $variation->product_id),
                ]);

            $stockAlerts = $baseStockList
                ->concat($variationStockList)
                ->sortBy('stock')
                ->take(8)
                ->values();

            $topProducts = DB::table('order_details')
                ->join('orders', 'orders.id', '=', 'order_details.order_id')
                ->join('products', 'products.id', '=', 'order_details.product_id')
                ->where('orders.order_status', 'delivered')
                ->where('products.status', 'active')
                ->whereNull('products.deleted_at')
                ->groupBy('products.id', 'products.name')
                ->select('products.id', 'products.name')
                ->selectRaw('SUM(order_details.qty) AS units_sold')
                ->selectRaw('SUM(order_details.total) AS revenue')
                ->orderByDesc('revenue')
                ->limit(5)
                ->get();

            $topProducts->each(function ($product) {
                $product->url = route('admin.product.edit', $product->id);
            });

            $categorySales = DB::table('order_details')
                ->join('orders', 'orders.id', '=', 'order_details.order_id')
                ->join('products', 'products.id', '=', 'order_details.product_id')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->where('orders.order_status', 'delivered')
                ->groupBy('categories.id', 'categories.name')
                ->select('categories.name')
                ->selectRaw('SUM(order_details.total) AS revenue')
                ->orderByDesc('revenue')
                ->limit(6)
                ->get();

            $paymentMethods = Order::query()
                ->where('order_status', 'delivered')
                ->selectRaw("COALESCE(NULLIF(payment_method, ''), 'Other') AS method")
                ->selectRaw('COUNT(*) AS order_count')
                ->groupBy('payment_method')
                ->orderByDesc('order_count')
                ->limit(6)
                ->get();

            $paymentStatuses = Order::query()
                ->selectRaw("COALESCE(NULLIF(payment_method, ''), 'Other') AS method")
                ->selectRaw("COALESCE(NULLIF(payment_status, ''), 'unknown') AS status")
                ->selectRaw('COUNT(*) AS order_count')
                ->groupBy('payment_method', 'payment_status')
                ->orderByDesc('order_count')
                ->limit(8)
                ->get();

            $buyerCounts = DB::query()
                ->fromSub(
                    DB::table('orders')
                        ->whereNotNull('customer_id')
                        ->where('order_status', 'delivered')
                        ->groupBy('customer_id')
                        ->select('customer_id')
                        ->selectRaw('COUNT(*) AS order_count'),
                    'buyers'
                )
                ->selectRaw('COUNT(*) AS total_buyers')
                ->selectRaw('COALESCE(SUM(CASE WHEN order_count > 1 THEN 1 ELSE 0 END), 0) AS repeat_buyers')
                ->first();

            $topBuyers = DB::table('orders')
                ->join('customers', 'customers.id', '=', 'orders.customer_id')
                ->where('orders.order_status', 'delivered')
                ->groupBy('customers.id', 'customers.name', 'customers.phone')
                ->select('customers.id', 'customers.name', 'customers.phone')
                ->selectRaw('COUNT(orders.id) AS delivered_orders')
                ->selectRaw('SUM(orders.total) AS lifetime_spend')
                ->orderByDesc('lifetime_spend')
                ->limit(5)
                ->get();

            $deliveryBreakdown = Order::query()
                ->whereIn('order_status', ['confirmed', 'out_for_delivery', 'schedule'])
                ->whereNotNull('delivery_method')
                ->selectRaw("COALESCE(NULLIF(delivery_method, ''), 'Unassigned') AS method")
                ->selectRaw('COUNT(*) AS shipment_count')
                ->groupBy('delivery_method')
                ->orderByDesc('shipment_count')
                ->get();

            $failedOrderRate = (int) $orders->lifetime_orders > 0
                ? round(((int) $orders->failed_or_returned_orders / (int) $orders->lifetime_orders) * 100, 1)
                : 0;

            return [
                'stats' => [
                    'revenue_this_month' => (float) $orders->revenue_this_month,
                    'revenue_this_week' => (float) $orders->revenue_this_week,
                    'revenue_today' => (float) $orders->revenue_today,
                    'revenue_previous_month' => (float) $orders->revenue_previous_month,
                    'revenue_change' => $this->percentageChange(
                        (float) $orders->revenue_this_month,
                        (float) $orders->revenue_previous_month
                    ),
                    'lifetime_revenue' => (float) $orders->lifetime_revenue,
                    'orders_today' => (int) $orders->orders_today,
                    'orders_yesterday' => (int) $orders->orders_yesterday,
                    'orders_change' => $this->percentageChange(
                        (int) $orders->orders_today,
                        (int) $orders->orders_yesterday
                    ),
                    'pending_orders' => (int) $orders->pending_orders,
                    'pending_deliveries' => (int) $orders->pending_deliveries,
                    'average_order_value' => (float) $orders->average_order_value,
                    'lifetime_orders' => (int) $orders->lifetime_orders,
                    'failed_order_rate' => $failedOrderRate,
                    'low_stock_count' => $baseLowStockCount + $lowStockVariationCount,
                    'out_of_stock_count' => $baseOutOfStockCount + $outOfStockVariationCount,
                    'active_products' => Product::where('status', 'active')->count(),
                    'active_categories' => Category::where('status', 1)->count(),
                    'customers' => Customer::count(),
                    'new_customers_today' => Customer::where('created_at', '>=', $today)
                        ->where('created_at', '<', $tomorrow)
                        ->count(),
                    'new_customers_this_week' => Customer::where('created_at', '>=', $now->copy()->startOfWeek())
                        ->where('created_at', '<', $now->copy()->startOfWeek()->addWeek())
                        ->count(),
                    'repeat_buyer_rate' => (int) $buyerCounts->total_buyers > 0
                        ? round(((int) $buyerCounts->repeat_buyers / (int) $buyerCounts->total_buyers) * 100, 1)
                        : 0,
                    'repeat_buyers' => (int) $buyerCounts->repeat_buyers,
                ],
                'chart' => $chart,
                'stock_alerts' => $stockAlerts,
                'top_products' => $topProducts,
                'category_sales' => $categorySales,
                'category_chart' => $categorySales->map(fn ($item) => [
                    'label' => $item->name,
                    'value' => (float) $item->revenue,
                ])->values(),
                'payment_methods' => $paymentMethods,
                'payment_chart' => $paymentMethods->map(fn ($item) => [
                    'label' => \Illuminate\Support\Str::headline($item->method),
                    'value' => (int) $item->order_count,
                ])->values(),
                'payment_statuses' => $paymentStatuses,
                'top_buyers' => $topBuyers,
                'delivery_breakdown' => $deliveryBreakdown,
                'recent_orders' => Order::with('customer')
                    ->latest()
                    ->limit(8)
                    ->get([
                        'id',
                        'invoice_no',
                        'customer_id',
                        'total',
                        'payment_method',
                        'payment_status',
                        'order_status',
                        'created_at',
                    ]),
            ];
        });

        return view('backend.index', [
            'summary' => $summary,
            'adminName' => auth()->user()->name,
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
        ]);
    }

    public function exportDailySales()
    {
        $date = today()->toDateString();
        $startOfDay = today();
        $startOfTomorrow = $startOfDay->copy()->addDay();

        return response()->streamDownload(function () use ($date, $startOfDay, $startOfTomorrow) {
            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'Invoice',
                'Customer',
                'Phone',
                'Order status',
                'Payment method',
                'Payment status',
                'Total (BDT)',
                'Created at',
            ]);

            Order::with('customer')
                ->where('created_at', '>=', $startOfDay)
                ->where('created_at', '<', $startOfTomorrow)
                ->where('order_status', 'delivered')
                ->orderBy('id')
                ->lazyById(500)
                ->each(function (Order $order) use ($output) {
                    fputcsv($output, [
                        $order->invoice_no,
                        $order->customer?->name,
                        $order->customer?->phone,
                        $order->order_status,
                        $order->payment_method,
                        $order->payment_status,
                        $order->total,
                        $order->created_at?->toDateTimeString(),
                    ]);
                });

            fclose($output);
        }, "daily-sales-{$date}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function percentageChange(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}