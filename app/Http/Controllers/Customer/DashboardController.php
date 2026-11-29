<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\OrderStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private const ORDER_STATUSES = ['all', 'pending', 'delivered', 'canceled'];

    public function dashboard(Request $request)
    {
        $customer = $request->user('customer');

        $stats = $customer->orders()
            ->selectRaw(
                'COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END), 0) AS pending_orders,
                COALESCE(SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END), 0) AS delivered_orders,
                COALESCE(SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END), 0) AS canceled_orders',
                ['pending', 'delivered', 'canceled']
            )
            ->first();

        $recentOrders = $customer->orders()
            ->with('orderDetails.product')
            ->latest()
            ->limit(5)
            ->get();

        return view('frontend.customer.dashboard', compact('customer', 'stats', 'recentOrders'));
    }

    public function orders(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(self::ORDER_STATUSES)],
        ]);
        $status = $validated['status'] ?? 'all';
        $customer = $request->user('customer');

        $statusCounts = $customer->orders()
            ->selectRaw('order_status, COUNT(*) AS aggregate')
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        $orderCounts = [
            'all' => $statusCounts->sum(),
            'pending' => (int) $statusCounts->get('pending', 0),
            'delivered' => (int) $statusCounts->get('delivered', 0),
            'canceled' => (int) $statusCounts->get('canceled', 0),
        ];

        $orders = $customer->orders()
            ->with('orderDetails.product')
            ->when($status !== 'all', fn ($query) => $query->where('order_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('frontend.customer.order', compact('orders', 'orderCounts', 'status'));
    }

    public function cancelOrder(Request $request, int $order)
    {
        $customer = $request->user('customer');

        $cancelled = DB::transaction(function () use ($customer, $order) {
            $customerOrder = $customer->orders()
                ->whereKey($order)
                ->lockForUpdate()
                ->firstOrFail();

            if ($customerOrder->order_status !== 'pending') {
                return false;
            }

            $pendingTransactions = Transaction::query()
                ->where('payment_type', 'product')
                ->where('payable_id', $customerOrder->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            if (!in_array($customerOrder->payment_status, ['failed', 'cancelled', 'canceled'], true)) {
                OrderStockService::restore($customerOrder);
                OrderStockService::specialDealRestore($customerOrder);
            }

            foreach ($pendingTransactions as $transaction) {
                $transaction->update(['status' => 'cancelled']);
            }

            $customerOrder->update([
                'order_status' => 'canceled',
                'payment_status' => $pendingTransactions->isNotEmpty()
                    ? 'cancelled'
                    : $customerOrder->payment_status,
            ]);

            return true;
        });

        if (!$cancelled) {
            return back()->with('error', 'Only pending orders can be canceled.');
        }

        return back()->with('success', 'Your order has been canceled.');
    }

    public function invoice(Request $request, int $order)
    {
        $order = $request->user('customer')->orders()
            ->with(['customer', 'orderDetails.product'])
            ->whereKey($order)
            ->firstOrFail();

        return view('frontend.customer.invoice', compact('order'));
    }

    public function profile(Request $request)
    {
        return view('frontend.customer.profile', [
            'customer' => $request->user('customer'),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $customer = $request->user('customer');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->ignore($customer->getKey()),
            ],
        ]);

        $customer->update($validated);

        return back()->with('success', 'Your profile has been updated.');
    }

    public function address(Request $request)
    {
        return view('frontend.customer.address', [
            'customer' => $request->user('customer'),
        ]);
    }

    public function updateAddress(Request $request)
    {
        $validated = $request->validate([
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user('customer')->update($validated);

        return back()->with('success', 'Your address has been updated.');
    }

    public function settings(Request $request)
    {
        return view('frontend.customer.settings', [
            'customer' => $request->user('customer'),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user('customer')->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Your password has been updated.');
    }
}
