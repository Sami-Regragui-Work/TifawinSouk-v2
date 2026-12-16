<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $this->cart($request);
        $cart->load('products.categorie');

        return view('client.cart.index', compact('cart'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $cart = $this->cart($request);
        $current = (int) ($cart->products()->whereKey($product->id)->first()?->pivot->quantity ?? 0);
        $quantity = $current + ($validated['quantity'] ?? 1);

        if ($quantity > $product->stock) {
            return back()->withErrors([
                'quantity' => "Only {$product->stock} unit(s) of {$product->name} in stock.",
            ]);
        }

        $cart->products()->syncWithoutDetaching([$product->id => ['quantity' => $quantity]]);

        return redirect()->route('client.cart.index')
            ->with('success', "{$product->name} added to your cart.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$product->stock],
        ]);

        $this->cart($request)->products()
            ->syncWithoutDetaching([$product->id => ['quantity' => $validated['quantity']]]);

        return back()->with('success', 'Cart updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->cart($request)->products()->detach($product->id);

        return back()->with('success', "{$product->name} removed from your cart.");
    }

    private function cart(Request $request)
    {
        return $request->user()->cart()->firstOrCreate([]);
    }
}
