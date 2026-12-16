<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">My Cart</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @if ($cart->products->count())
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="[&_th]:px-6 [&_th]:py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">
                                <th>Product</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th><th></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($cart->products as $product)
                                <tr class="[&_td]:px-6 [&_td]:py-4 text-sm text-gray-900 dark:text-gray-100">
                                    <td><a href="{{ route('products.show', $product) }}" class="font-medium">{{ $product->name }}</a></td>
                                    <td>{{ number_format($product->price, 2) }} DH</td>
                                    <td>
                                        <form method="POST" action="{{ route('client.cart.update', $product) }}" class="flex items-center gap-2">
                                            @csrf @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $product->pivot->quantity }}" min="1" max="{{ $product->stock }}"
                                                   class="w-20 rounded-md border-gray-300 dark:bg-gray-900">
                                            <button class="text-indigo-600 hover:text-indigo-900 font-medium">Update</button>
                                        </form>
                                    </td>
                                    <td>{{ number_format($product->price * $product->pivot->quantity, 2) }} DH</td>
                                    <td>
                                        <form method="POST" action="{{ route('client.cart.destroy', $product) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:text-red-900 font-medium">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700 flex flex-wrap items-center justify-between gap-4">
                        <p class="font-bold text-gray-900 dark:text-gray-100">Total: {{ number_format($cart->total(), 2) }} DH</p>
                        <form method="POST" action="{{ route('client.orders.store') }}">
                            @csrf
                            <x-primary-button>Checkout (cash on delivery)</x-primary-button>
                        </form>
                    </div>
                </div>
            @else
                <div class="text-center py-20">
                    <h3 class="text-gray-700 dark:text-gray-300 mb-4">Your cart is empty.</h3>
                    <a href="{{ route('products.index') }}" class="bg-blue-500 text-white px-4 py-2 rounded">Shop Now</a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
