<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ $product->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if ($product->image_path && $product->image_path !== 'x')
                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-72 w-full object-cover rounded mb-6">
                @endif
                <p class="text-xs uppercase tracking-wide text-gray-500">{{ $product->categorie?->title }}</p>
                <p class="mt-2 text-gray-700 dark:text-gray-300">{{ $product->description }}</p>
                <p class="mt-4 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($product->price, 2) }} DH</p>
                <p class="text-sm {{ $product->isInStock() ? 'text-green-600' : 'text-red-600' }}">
                    {{ $product->isInStock() ? $product->stock.' in stock' : 'Out of stock' }}
                </p>

                @auth
                    <form method="POST" action="{{ route('client.cart.store', $product) }}" class="mt-6 flex items-center gap-3">
                        @csrf
                        <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}"
                               class="w-24 rounded-md border-gray-300 dark:bg-gray-900 dark:text-gray-100">
                        <x-primary-button :disabled="! $product->isInStock()">Add to cart</x-primary-button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="mt-6 inline-block text-indigo-600 hover:text-indigo-900 font-medium">Log in to buy</a>
                @endauth

                <a href="{{ route('products.index') }}" class="mt-6 block text-sm text-gray-500 hover:text-gray-700">&larr; Back to shop</a>
            </div>
        </div>
    </div>
</x-app-layout>
