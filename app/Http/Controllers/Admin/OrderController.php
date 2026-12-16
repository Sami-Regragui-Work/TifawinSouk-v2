<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource, optionally filtered by status.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Order::STATUSES)],
        ]);

        $orders = Order::with(['client', 'products'])
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $order->load(['client', 'products']);
        return view('admin.orders.show', compact('order'));
    }

    /**
     * Move an order through pending -> confirmed -> shipped -> delivered,
     * or cancel it (which restores stock exactly once). Cancelled and
     * delivered orders are final.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        if (in_array($order->status, ['cancelled', 'delivered'], true)
            && $validated['status'] !== $order->status) {
            return back()->withErrors([
                'status' => "A {$order->status} order can no longer change status.",
            ]);
        }

        DB::transaction(function () use ($order, $validated) {
            if ($validated['status'] === 'cancelled' && $order->status !== 'cancelled') {
                foreach ($order->products as $product) {
                    Product::withTrashed()->whereKey($product->id)
                        ->increment('stock', (int) $product->pivot->quantity);
                }
            }

            $order->update(['status' => $validated['status']]);
        });

        return back()->with('success', "Order #{$order->id} is now {$validated['status']}.");
    }
}
