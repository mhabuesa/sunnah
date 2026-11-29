@extends('frontend.layouts.app')

@section('title', 'Customer Dashboard')

@push('header_script')
    @include('frontend.customer.partials.panel-styles')
@endpush

@section('content')
    <div class="container py-5">
        <div class="row g-4">
            @include('frontend.customer.partials.sidebar')

            <div class="col-lg-9 col-md-8">
                <div class="customer-content">
                    <div class="dashboard-header">
                        <h2>My Dashboard</h2>
                        <p>Welcome back, <strong>{{ $customer->name }}</strong>.</p>
                    </div>

                    <div class="row g-3 mb-4">
                        @foreach ([
                            ['Total orders', $stats->total_orders ?? 0, 'fa-box'],
                            ['Pending', $stats->pending_orders ?? 0, 'fa-clock'],
                            ['Delivered', $stats->delivered_orders ?? 0, 'fa-circle-check'],
                            ['Canceled', $stats->canceled_orders ?? 0, 'fa-ban'],
                        ] as [$label, $count, $icon])
                            <div class="col-sm-6 col-xl-3">
                                <div class="dashboard-stat-card">
                                    <div class="stat-icon"><i class="fa-solid {{ $icon }}"></i></div>
                                    <div>
                                        <h3>{{ $count }}</h3>
                                        <p>{{ $label }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="dashboard-card mb-4">
                        <div class="dashboard-card-header">
                            <div>
                                <h3>Recent orders</h3>
                                <p>Your latest purchases and their current status.</p>
                            </div>
                            <a class="view-all-btn" href="{{ route('customer.orders') }}">View all orders</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table customer-order-table">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Items</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentOrders as $order)
                                        <tr>
                                            <td class="fw-semibold">{{ $order->invoice_no }}</td>
                                            <td>
                                                @forelse ($order->orderDetails->take(2) as $detail)
                                                    <div>{{ $detail->product?->name ?? 'Product' }} × {{ $detail->qty }}</div>
                                                @empty
                                                    <span class="text-muted">No items</span>
                                                @endforelse
                                                @if ($order->orderDetails->count() > 2)
                                                    <small class="text-muted">+{{ $order->orderDetails->count() - 2 }} more</small>
                                                @endif
                                            </td>
                                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                                            <td>
                                                <span class="badge {{ $order->order_status === 'pending' ? 'bg-warning text-dark' : ($order->order_status === 'delivered' ? 'bg-success' : ($order->order_status === 'canceled' ? 'bg-secondary' : 'bg-info text-dark')) }}">
                                                    {{ ucwords(str_replace('_', ' ', $order->order_status)) }}
                                                </span>
                                            </td>
                                            <td>৳{{ number_format($order->total) }}</td>
                                            <td>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="{{ route('customer.orders.invoice', $order->id) }}">Invoice</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center text-muted py-4" colspan="6">
                                                You have not placed any orders yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div>
                                <h3>Account information</h3>
                                <p>Review your contact and delivery details.</p>
                            </div>
                            <a class="view-all-btn" href="{{ route('customer.profile') }}">Edit profile</a>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><span class="text-muted">Name</span><div class="fw-semibold">{{ $customer->name }}</div></div>
                            <div class="col-md-6"><span class="text-muted">Email</span><div class="fw-semibold">{{ $customer->email ?: 'Not provided' }}</div></div>
                            <div class="col-md-6"><span class="text-muted">Phone</span><div class="fw-semibold">{{ $customer->phone }}</div></div>
                            <div class="col-md-6"><span class="text-muted">Address</span><div class="fw-semibold">{{ $customer->address ?: 'Not provided' }}</div></div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a class="btn btn-outline-primary" href="{{ route('customer.address') }}">Update address</a>
                            <a class="btn btn-outline-secondary" href="{{ route('customer.settings') }}">Account settings</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
