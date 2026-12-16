<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                <p>{{ __("You're logged in!") }} {{ auth()->user()->name }} ({{ auth()->user()->role?->name }})</p>
                <ul class="mt-4 space-y-2 text-indigo-600">
                    <li><a href="{{ route('products.index') }}">Shop</a></li>
                    <li><a href="{{ route('client.cart.index') }}">My cart</a></li>
                    <li><a href="{{ route('client.orders.index') }}">My orders</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ url('/admin') }}">Filament admin panel</a></li>
                        <li><a href="{{ route('admin.orders.index') }}">All orders</a></li>
                        <li><a href="{{ route('admin.users.index') }}">Users</a></li>
                        <li><a href="{{ route('categories.index') }}">Categories</a></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
