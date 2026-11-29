@extends('backend.layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $stats = $summary['stats'];
        $statusClasses = [
            'pending' => 'warning',
            'on_review' => 'info',
            'confirmed' => 'primary',
            'out_for_delivery' => 'primary',
            'delivered' => 'success',
            'failed' => 'danger',
            'canceled' => 'danger',
            'returned' => 'danger',
            'schedule' => 'info',
        ];
    @endphp

    <div class="content">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 py-3">
            <div>
                <h1 class="h3 fw-bold mb-1">Business overview</h1>
                <p class="text-muted mb-0">
                    Welcome back, {{ $adminName }}. Here is your store's performance at a glance.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('orders.view')
                <a class="btn btn-alt-secondary" href="{{ route('admin.orders.list', 'all') }}">
                    <i class="fa fa-cart-shopping me-1"></i> Orders
                </a>
                @endcan
                @can('pos.access')
                <a class="btn btn-primary" href="{{ route('admin.pos.index') }}">
                    <i class="fa fa-plus me-1"></i> Create order
                </a>
                @endcan
                @can('products.create')
                <a class="btn btn-alt-primary" href="{{ route('admin.product.create') }}">
                    <i class="fa fa-box me-1"></i> Add product
                </a>
                @endcan
                @can('dashboard.export-sales')
                <a class="btn btn-alt-secondary" href="{{ route('admin.dashboard.export-daily-sales') }}">
                    <i class="fa fa-download me-1"></i> Export today's delivered orders
                </a>
                @endcan
            </div>
        </div>

        <div class="row items-push">
            <div class="col-sm-6 col-xxl-3">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-content block-content-full">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-sm fw-semibold text-muted text-uppercase">Delivered revenue this month</div>
                                <div class="fs-2 fw-bold mt-2">৳{{ number_format($stats['revenue_this_month']) }}</div>
                            </div>
                            <span class="item item-rounded-lg bg-primary-lighter">
                                <i class="fa fa-chart-line fs-4 text-primary"></i>
                            </span>
                        </div>
                        <div class="fs-sm text-muted mt-3">
                            @if ($stats['revenue_change'] === null)
                                No previous-month baseline
                            @else
                                <span class="{{ $stats['revenue_change'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    <i class="fa fa-caret-{{ $stats['revenue_change'] >= 0 ? 'up' : 'down' }} me-1"></i>
                                    {{ abs($stats['revenue_change']) }}%
                                </span>
                                vs. previous month
                            @endif
                        </div>
                        <div class="fs-sm text-muted mt-1">Today: ৳{{ number_format($stats['revenue_today']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-content block-content-full">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-sm fw-semibold text-muted text-uppercase">Orders today</div>
                                <div class="fs-2 fw-bold mt-2">{{ number_format($stats['orders_today']) }}</div>
                            </div>
                            <span class="item item-rounded-lg bg-info-lighter">
                                <i class="fa fa-bag-shopping fs-4 text-info"></i>
                            </span>
                        </div>
                        <div class="fs-sm text-muted mt-3">
                            @if ($stats['orders_change'] === null)
                                No previous-day baseline
                            @else
                                <span class="{{ $stats['orders_change'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    <i class="fa fa-caret-{{ $stats['orders_change'] >= 0 ? 'up' : 'down' }} me-1"></i>
                                    {{ abs($stats['orders_change']) }}%
                                </span>
                                vs. yesterday
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-content block-content-full">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-sm fw-semibold text-muted text-uppercase">Low-stock items</div>
                                <div class="fs-2 fw-bold mt-2">{{ number_format($stats['low_stock_count']) }}</div>
                            </div>
                            <span class="item item-rounded-lg bg-warning-lighter">
                                <i class="fa fa-triangle-exclamation fs-4 text-warning"></i>
                            </span>
                        </div>
                        <div class="fs-sm text-muted mt-3">
                            {{ number_format($stats['out_of_stock_count']) }} out of stock · at or below {{ $lowStockThreshold }} units
                            <a class="ms-1" href="{{ route('admin.product.index') }}">Manage stock</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-content block-content-full">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-sm fw-semibold text-muted text-uppercase">Pending deliveries</div>
                                <div class="fs-2 fw-bold mt-2">{{ number_format($stats['pending_deliveries']) }}</div>
                            </div>
                            <span class="item item-rounded-lg bg-success-lighter">
                                <i class="fa fa-truck-fast fs-4 text-success"></i>
                            </span>
                        </div>
                        <div class="fs-sm text-muted mt-3">
                            {{ number_format($stats['pending_orders']) }} orders still pending confirmation
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row items-push">
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Lifetime delivered revenue</div>
                        <div class="fs-4 fw-bold mt-1">৳{{ number_format($stats['lifetime_revenue']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Delivered revenue this week</div>
                        <div class="fs-4 fw-bold mt-1">৳{{ number_format($stats['revenue_this_week']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Average delivered order</div>
                        <div class="fs-4 fw-bold mt-1">৳{{ number_format($stats['average_order_value']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Active products</div>
                        <div class="fs-4 fw-bold mt-1">{{ number_format($stats['active_products']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Active categories</div>
                        <div class="fs-4 fw-bold mt-1">{{ number_format($stats['active_categories']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-2">
                <div class="block block-rounded mb-0">
                    <div class="block-content block-content-full">
                        <div class="fs-sm text-muted">Total orders</div>
                        <div class="fs-4 fw-bold mt-1">{{ number_format($stats['lifetime_orders']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row items-push">
            <div class="col-xl-8">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <div>
                            <h3 class="block-title">Sales and order trend</h3>
                            <div class="fs-sm text-muted">Last 14 days · revenue from delivered orders placed in each period</div>
                        </div>
                    </div>
                    <div class="block-content block-content-full">
                        @if ($stats['lifetime_orders'] > 0)
                            <div style="height: 320px"><canvas id="sales-trend-chart" aria-label="Daily revenue and order trend"></canvas></div>
                        @else
                            <div class="text-center text-muted py-5">
                                <i class="fa fa-chart-line fs-2 d-block mb-2"></i>
                                Sales trends will appear once your store has orders.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <div>
                            <h3 class="block-title">Sales by category</h3>
                            <div class="fs-sm text-muted">Delivered product revenue</div>
                        </div>
                    </div>
                    <div class="block-content block-content-full">
                        @if ($summary['category_sales']->isNotEmpty())
                            <div style="height: 280px"><canvas id="category-sales-chart" aria-label="Sales by category"></canvas></div>
                        @else
                            <div class="text-center text-muted py-5">Category sales will appear after the first delivered order.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row items-push">
            <div class="col-xl-5">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Payment methods</h3>
                    </div>
                    <div class="block-content block-content-full">
                        @if ($summary['payment_methods']->isNotEmpty())
                            <div style="height: 260px"><canvas id="payment-method-chart" aria-label="Delivered orders by payment method"></canvas></div>
                        @else
                            <div class="text-center text-muted py-5">Payment mix will appear after the first delivered order.</div>
                        @endif
                        @if ($summary['payment_statuses']->isNotEmpty())
                            <div class="table-responsive mt-3">
                                <table class="table table-sm table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Gateway</th>
                                            <th>Status</th>
                                            <th class="text-end">Orders</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($summary['payment_statuses'] as $payment)
                                            @php
                                                $paymentStatusClass = match ($payment->status) {
                                                    'paid' => 'success',
                                                    'failed', 'cancelled' => 'danger',
                                                    'pending', 'unpaid' => 'warning',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <tr>
                                                <td>{{ \Illuminate\Support\Str::headline($payment->method) }}</td>
                                                <td><span class="badge bg-{{ $paymentStatusClass }}">{{ \Illuminate\Support\Str::headline($payment->status) }}</span></td>
                                                <td class="text-end">{{ number_format($payment->order_count) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-7">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <div>
                            <h3 class="block-title">Delivery pipeline</h3>
                            <div class="fs-sm text-muted">Confirmed, scheduled, or out for delivery</div>
                        </div>
                        @can('orders.view')
                            <a class="btn btn-sm btn-alt-secondary" href="{{ route('admin.orders.list', 'out_for_delivery') }}">View orders</a>
                        @endcan
                    </div>
                    <div class="block-content">
                        @if ($summary['delivery_breakdown']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Courier</th>
                                            <th class="text-end">Open shipments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($summary['delivery_breakdown'] as $delivery)
                                            <tr>
                                                <td class="fw-semibold">{{ \Illuminate\Support\Str::headline($delivery->method) }}</td>
                                                <td class="text-end">{{ number_format($delivery->shipment_count) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-5">No open shipments have a courier assigned yet.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row items-push">
            <div class="col-xl-7">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Recent orders</h3>
                        <a class="btn btn-sm btn-alt-secondary" href="{{ route('admin.orders.list', 'all') }}">All orders</a>
                    </div>
                    <div class="block-content block-content-full">
                        @if ($summary['recent_orders']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Customer</th>
                                            <th>Status</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($summary['recent_orders'] as $order)
                                            <tr>
                                                <td>
                                                    @can('orders.view')
                                                        <a class="fw-semibold" href="{{ route('admin.orders.details', $order->id) }}">
                                                            {{ $order->invoice_no }}
                                                        </a>
                                                    @else
                                                        <span class="fw-semibold">{{ $order->invoice_no }}</span>
                                                    @endcan
                                                    <div class="fs-xs text-muted">{{ $order->created_at->format('M j, g:i A') }}</div>
                                                </td>
                                                <td>{{ $order->customer?->name ?? 'Guest' }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $statusClasses[$order->order_status] ?? 'secondary' }}">
                                                        {{ \Illuminate\Support\Str::headline($order->order_status) }}
                                                    </span>
                                                </td>
                                                <td class="text-end fw-semibold">৳{{ number_format($order->total) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-5">No orders yet. Orders will appear here as soon as they are placed.</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <div>
                            <h3 class="block-title">Stock alerts</h3>
                            <div class="fs-sm text-muted">Products and variants with 5 or fewer units</div>
                        </div>
                        <a class="btn btn-sm btn-alt-secondary" href="{{ route('admin.product.index') }}">Inventory</a>
                    </div>
                    <div class="block-content">
                        @if ($summary['stock_alerts']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Product / SKU</th>
                                            <th class="text-end">Stock</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($summary['stock_alerts'] as $stock)
                                            <tr>
                                                <td>
                                                    @can('products.view')
                                                        <a class="fw-semibold" href="{{ $stock['url'] }}">{{ $stock['name'] }}</a>
                                                    @else
                                                        <span class="fw-semibold">{{ $stock['name'] }}</span>
                                                    @endcan
                                                    <div class="fs-xs text-muted">SKU {{ $stock['sku'] }}</div>
                                                </td>
                                                <td class="text-end">
                                                    <span class="badge bg-{{ $stock['stock'] === 0 ? 'danger' : 'warning' }}">
                                                        {{ $stock['stock'] }} left
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-5">
                                <i class="fa fa-circle-check fs-2 text-success d-block mb-2"></i>
                                No products are at or below the restock threshold.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row items-push">
            <div class="col-xl-6">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Top performing products</h3>
                    </div>
                    <div class="block-content">
                        @if ($summary['top_products']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th class="text-end">Units sold</th>
                                            <th class="text-end">Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($summary['top_products'] as $product)
                                            <tr>
                                                <td>
                                                    @if ($product->url && auth()->user()->can('products.view'))
                                                        <a class="fw-semibold" href="{{ $product->url }}">{{ $product->name }}</a>
                                                    @else
                                                        <span class="fw-semibold">{{ $product->name }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">{{ number_format($product->units_sold) }}</td>
                                                <td class="text-end fw-semibold">৳{{ number_format($product->revenue) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-5">Best sellers will appear after a delivered order.</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="block block-rounded h-100 mb-0">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Customer health</h3>
                        <a class="btn btn-sm btn-alt-secondary" href="{{ route('admin.customer.index') }}">Customers</a>
                    </div>
                    <div class="block-content">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="fs-3 fw-bold">{{ number_format($stats['customers']) }}</div>
                                <div class="fs-sm text-muted">Customers</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-3 fw-bold">{{ number_format($stats['new_customers_today']) }}</div>
                                <div class="fs-sm text-muted">New today</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-3 fw-bold">{{ number_format($stats['new_customers_this_week']) }}</div>
                                <div class="fs-sm text-muted">New this week</div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between border-top py-3">
                            <span class="text-muted">Repeat buyers</span>
                            <strong>{{ number_format($stats['repeat_buyers']) }} ({{ $stats['repeat_buyer_rate'] }}%)</strong>
                        </div>
                        <div class="d-flex justify-content-between border-top py-3">
                            <span class="text-muted">Failed / returned order rate</span>
                            <strong>{{ $stats['failed_order_rate'] }}%</strong>
                        </div>
                        @if ($summary['top_buyers']->isNotEmpty())
                            <h4 class="fs-sm fw-semibold text-uppercase text-muted mt-3">Top buyers by delivered spend</h4>
                            @foreach ($summary['top_buyers'] as $buyer)
                                <div class="d-flex justify-content-between align-items-center border-top py-2">
                                    <div>
                                        <div class="fw-semibold">{{ $buyer->name ?: 'Customer' }}</div>
                                        <div class="fs-xs text-muted">{{ $buyer->phone }}</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold">৳{{ number_format($buyer->lifetime_spend) }}</div>
                                        <div class="fs-xs text-muted">{{ $buyer->delivered_orders }} delivered</div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center text-muted py-4">Buyer insights will appear after delivered orders.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('footer_scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chartColors = ['#0665d0', '#e04f1a', '#82b54b', '#f3b760', '#a16eff', '#5c80d1'];
            const chartData = @json($summary['chart']);
            const categoryData = @json($summary['category_chart']);
            const paymentData = @json($summary['payment_chart']);

            const trendCanvas = document.getElementById('sales-trend-chart');
            if (trendCanvas) {
                new Chart(trendCanvas, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [
                            {
                                type: 'line',
                                label: 'Delivered revenue (৳)',
                                data: chartData.revenue,
                                yAxisID: 'revenue',
                                borderColor: chartColors[0],
                                backgroundColor: chartColors[0],
                                tension: 0.35,
                                pointRadius: 3,
                            },
                            {
                                label: 'Orders',
                                data: chartData.orders,
                                yAxisID: 'orders',
                                backgroundColor: 'rgba(130, 181, 75, 0.65)',
                                borderRadius: 4,
                            },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            orders: { beginAtZero: true, position: 'left', title: { display: true, text: 'Orders' }, ticks: { precision: 0 } },
                            revenue: { beginAtZero: true, position: 'right', title: { display: true, text: 'Revenue (৳)' }, grid: { drawOnChartArea: false } },
                        },
                    },
                });
            }

            function renderDoughnut(canvasId, items, label) {
                const canvas = document.getElementById(canvasId);
                if (!canvas || !items.length) return;

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: items.map(item => item.label),
                        datasets: [{
                            label,
                            data: items.map(item => item.value),
                            backgroundColor: chartColors,
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        cutout: '62%',
                        plugins: { legend: { position: 'bottom' } },
                    },
                });
            }

            renderDoughnut('category-sales-chart', categoryData, 'Revenue (৳)');
            renderDoughnut('payment-method-chart', paymentData, 'Orders');
        });
    </script>
@endpush
