<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index()
    {
        $orders = request()->user()->orders()->with('products')->latest()->paginate(10);

        return view('client.orders.index', compact('orders'));
    }

    /**
     * Checkout: turn the cart into an order. Prices are snapshotted on the
     * pivot, stock is decremented and the cart emptied, all in one
     * transaction. Payment is cash on delivery - there is no payment
     * gateway in this project.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = DB::transaction(function () use ($request) {
            $user = $request->user();
            $cart = $user->cart()->with('products')->first();

            if (! $cart || $cart->products->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $order = Order::create(['client_id' => $user->id]);

            foreach ($cart->products as $item) {
                // Re-read under lock so two checkouts cannot oversell.
                $product = Product::whereKey($item->id)->lockForUpdate()->firstOrFail();
                $quantity = (int) $item->pivot->quantity;

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Only {$product->stock} unit(s) of {$product->name} left in stock.",
                    ]);
                }

                $order->products()->attach($product->id, [
                    'quantity' => $quantity,
                    'price_at_purchase' => $product->price,
                ]);

                $product->decrement('stock', $quantity);
            }

            $cart->products()->detach();

            return $order;
        });

        return redirect()->route('client.orders.show', $order)
            ->with('success', 'Order placed successfully! Payment is cash on delivery.');
    }

    public function show(Order $order)
    {
        $order->load('products');

        return view('client.orders.show', compact('order'));
    }

    /** Cancel an order and put its quantities back into stock. */
    public function destroy(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order) {
            foreach ($order->products as $product) {
                $product->increment('stock', (int) $product->pivot->quantity);
            }

            $order->products()->detach();
            $order->delete();
        });

        return redirect()->route('client.orders.index')
            ->with('success', 'Order cancelled successfully; stock restored.');
    }
}
