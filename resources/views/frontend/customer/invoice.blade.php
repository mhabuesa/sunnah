<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->invoice_no }}</title>
    <style>
        body { background: #f3f5f7; color: #24292f; font: 14px Arial, sans-serif; margin: 0; padding: 24px; }
        .invoice { background: #fff; margin: 0 auto; max-width: 850px; padding: 36px; }
        .top, .columns, .totals { display: flex; justify-content: space-between; gap: 24px; }
        .top { align-items: flex-start; border-bottom: 2px solid #0dab91; margin-bottom: 24px; padding-bottom: 18px; }
        h1, h2, p { margin-top: 0; }
        h1 { font-size: 24px; }
        h2 { font-size: 14px; margin-bottom: 8px; }
        .muted { color: #687078; }
        table { border-collapse: collapse; margin: 24px 0; width: 100%; }
        th, td { border-bottom: 1px solid #e6e9ec; padding: 10px 8px; text-align: left; }
        th { background: #f7f9fa; }
        .number { text-align: right; white-space: nowrap; }
        .totals { justify-content: flex-end; }
        .totals table { max-width: 320px; margin-top: 0; }
        .actions { margin: 0 auto 16px; max-width: 850px; text-align: right; }
        .actions a, .actions button { background: #0dab91; border: 0; border-radius: 4px; color: #fff; cursor: pointer; display: inline-block; padding: 9px 14px; text-decoration: none; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } .invoice { max-width: none; padding: 18px; } }
        @media (max-width: 600px) { body { padding: 10px; } .invoice { padding: 18px; } .top, .columns { flex-direction: column; gap: 10px; } }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('customer.orders') }}">Back to orders</a>
        <button type="button" onclick="window.print()">Print invoice</button>
    </div>
    <main class="invoice">
        <header class="top">
            <div>
                <h1>{{ config('app.name') }}</h1>
                <p class="muted mb-0">Order invoice</p>
            </div>
            <div>
                <strong>Invoice {{ $order->invoice_no }}</strong>
                <div class="muted">{{ $order->created_at->format('M d, Y') }}</div>
                <div class="muted">{{ ucwords(str_replace('_', ' ', $order->order_status)) }}</div>
            </div>
        </header>

        <section class="columns">
            <div>
                <h2>Customer</h2>
                <div>{{ $order->customer?->name }}</div>
                <div>{{ $order->customer?->phone }}</div>
                <div>{{ $order->customer?->email }}</div>
            </div>
            <div>
                <h2>Shipping address</h2>
                <div>{{ $order->shipping_address }}</div>
            </div>
            <div>
                <h2>Payment</h2>
                <div>{{ strtoupper($order->payment_method ?? 'N/A') }}</div>
                <div>{{ ucfirst($order->payment_status ?? 'pending') }}</div>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="number">Qty</th>
                    <th class="number">Unit price</th>
                    <th class="number">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderDetails as $detail)
                    <tr>
                        <td>
                            {{ $detail->product?->name ?? 'Product' }}
                            @if ($detail->variant)
                                <div class="muted">{{ $detail->variant }}</div>
                            @endif
                        </td>
                        <td class="number">{{ $detail->qty }}</td>
                        <td class="number">৳{{ number_format($detail->price) }}</td>
                        <td class="number">৳{{ number_format($detail->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <table>
                <tr>
                    <td>Subtotal</td>
                    <td class="number">৳{{ number_format($order->subtotal ?? $order->orderDetails->sum('total')) }}</td>
                </tr>
                @if (($order->discount_amount ?? 0) + ($order->extra_discount ?? 0) > 0)
                    <tr>
                        <td>Discount</td>
                        <td class="number">-৳{{ number_format(($order->discount_amount ?? 0) + ($order->extra_discount ?? 0)) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Delivery</td>
                    <td class="number">৳{{ number_format($order->shipping_cost ?? 0) }}</td>
                </tr>
                <tr>
                    <th>Total</th>
                    <th class="number">৳{{ number_format($order->total) }}</th>
                </tr>
            </table>
        </div>
    </main>
</body>
</html>
