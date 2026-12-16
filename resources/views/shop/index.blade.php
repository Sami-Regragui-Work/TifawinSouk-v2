<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">TifawinSouk - Shop</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('products.index') }}" class="flex flex-wrap gap-3 mb-8">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..."
                       class="rounded-md border-gray-300 dark:bg-gray-800 dark:text-gray-100">
                <select name="category" class="rounded-md border-gray-300 dark:bg-gray-800 dark:text-gray-100">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->title }}</option>
                    @endforeach
                </select>
                <x-primary-button>Search</x-primary-button>
            </form>

            @if ($products->count())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-5 flex flex-col">
                            @if ($product->image_path && $product->image_path !== 'x')
                                <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-40 w-full object-cover rounded mb-4">
                            @endif
                            <p class="text-xs uppercase tracking-wide text-gray-500">{{ $product->categorie?->title }}</p>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                            </h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 flex-1">{{ \Illuminate\Support\Str::limit($product->description, 90) }}</p>
                            <p class="mt-3 font-bold text-gray-900 dark:text-gray-100">{{ number_format($product->price, 2) }} DH</p>
                            <p class="text-sm {{ $product->isInStock() ? 'text-green-600' : 'text-red-600' }}">
                                {{ $product->isInStock() ? $product->stock.' in stock' : 'Out of stock' }}
                            </p>
                            @auth
                                <form method="POST" action="{{ route('client.cart.store', $product) }}" class="mt-4">
                                    @csrf
                                    <x-primary-button :disabled="! $product->isInStock()">Add to cart</x-primary-button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="mt-4 text-sm text-indigo-600 hover:text-indigo-900 font-medium">Log in to buy</a>
                            @endauth
                        </div>
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @else
                <p class="text-gray-600 dark:text-gray-400">No products found.</p>
            @endif
        </div>
    </div>
</x-app-layout>
