<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Order #{{ $order->id }} (admin)</h2></x-slot>
    <div class="py-12"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 text-sm text-gray-600 dark:text-gray-400">
                Client: {{ $order->client?->name }} ({{ $order->client?->email }}, {{ $order->client?->phone }})<br>
                Address: {{ $order->client?->address }} - placed {{ $order->created_at->format('d/m/Y H:i') }}<br>
                Status: <strong>{{ ucfirst($order->status) }}</strong>
            </div>
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr class="[&_th]:px-6 [&_th]:py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">
                    <th>Product</th><th>Quantity</th><th>Price at purchase</th><th>Subtotal</th></tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($order->products as $product)
                    <tr class="[&_td]:px-6 [&_td]:py-4 text-sm text-gray-900 dark:text-gray-100">
                        <td>{{ $product->name }}</td><td>{{ $product->pivot->quantity }}</td>
                        <td>{{ number_format($product->pivot->price_at_purchase, 2) }} DH</td>
                        <td>{{ number_format($product->pivot->quantity * $product->pivot->price_at_purchase, 2) }} DH</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700 font-bold text-gray-900 dark:text-gray-100">
                Total: {{ number_format($order->total(), 2) }} DH
            </div>
            @session('success')
                <div class="px-6 py-3 bg-green-100 text-green-800">{{ $value }}</div>
            @endsession
            @if ($errors->any())
                <div class="px-6 py-3 bg-red-100 text-red-800">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('admin.orders.update', $order) }}"
                  class="px-6 py-4 flex flex-wrap items-end gap-3">
                @csrf @method('PATCH')
                <label class="flex flex-col text-sm text-gray-700 dark:text-gray-300">Status
                    <select name="status" class="rounded border-gray-300 dark:bg-gray-800">
                        @foreach (\App\Models\Order::STATUSES as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Update status</button>
                <span class="text-sm text-gray-500">Cancelling restores stock. Cancelled and delivered orders are final.</span>
            </form>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="mt-6 inline-block text-sm text-gray-500 hover:text-gray-700">&larr; All orders</a>
    </div></div>
</x-app-layout>
