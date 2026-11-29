@extends('frontend.layouts.app')

@section('title', 'My Orders')

@push('header_script')
    @include('frontend.customer.partials.panel-styles')
@endpush

@section('content')
    <div class="container py-5">
        <div class="row g-4">
            @include('frontend.customer.partials.sidebar')

            <div class="col-lg-9 col-md-8">
                <div class="customer-content">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div>
                                <h3>My Orders</h3>
                                <p>View your order history, invoices, and pending order options.</p>
                            </div>
                        </div>

                        <div class="customer-order-tabs mb-4">
                            @foreach ([
                                'all' => 'All',
                                'pending' => 'Pending',
                                'delivered' => 'Delivered',
                                'canceled' => 'Canceled',
                            ] as $key => $label)
                                <a class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}"
                                    href="{{ route('customer.orders', ['status' => $key]) }}">
                                    {{ $label }} <span class="ms-1">{{ $orderCounts[$key] }}</span>
                                </a>
                            @endforeach
                        </div>

                        <div class="table-responsive">
                            <table class="table customer-order-table">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Items</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($orders as $order)
                                        <tr>
                                            <td class="fw-semibold">{{ $order->invoice_no }}</td>
                                            <td>
                                                @forelse ($order->orderDetails->take(2) as $detail)
                                                    <div>
                                                        {{ $detail->product?->name ?? 'Product' }}
                                                        @if ($detail->variant)
                                                            <small class="text-muted">({{ $detail->variant }})</small>
                                                        @endif
                                                        × {{ $detail->qty }}
                                                    </div>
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
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a class="btn btn-sm btn-outline-primary"
                                                        href="{{ route('customer.orders.invoice', $order->id) }}">Invoice</a>
                                                    @if ($order->order_status === 'pending')
                                                        <form method="POST"
                                                            action="{{ route('customer.orders.cancel', $order->id) }}"
                                                            onsubmit="return confirm('Cancel this pending order?')">
                                                            @csrf
                                                            <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                                                        </form>
                                                    @endif
                                                </div>
                                                @if ($order->order_status === 'pending' && $order->payment_status === 'paid')
                                                    <small class="d-block text-muted mt-1">Refunds are not automatic; contact support.</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center text-muted py-4" colspan="6">
                                                No {{ $status === 'all' ? '' : $status . ' ' }}orders found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{ $orders->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
