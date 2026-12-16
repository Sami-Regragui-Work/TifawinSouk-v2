<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Orders (admin)</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-4 flex items-end gap-3">
            <label class="flex flex-col text-sm text-gray-700 dark:text-gray-300">Status
                <select name="status" class="rounded border-gray-300 dark:bg-gray-800">
                    <option value="">All</option>
                    @foreach (\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Filter</button>
        </form>
        @session('success')
            <div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800">{{ $value }}</div>
        @endsession
        @if ($errors->any())
            <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800">{{ $errors->first() }}</div>
        @endif
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr class="[&_th]:px-6 [&_th]:py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">
                    <th>N&deg;</th><th>Client</th><th>Date</th><th>Items</th><th>Status</th><th>Total</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($orders as $order)
                    <tr class="[&_td]:px-6 [&_td]:py-4 text-sm text-gray-900 dark:text-gray-100">
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->client?->name }} ({{ $order->client?->email }})</td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->products->sum('pivot.quantity') }}</td>
                        <td>{{ ucfirst($order->status) }}</td>
                        <td>{{ number_format($order->total(), 2) }} DH</td>
                        <td><a href="{{ route('admin.orders.show', $order) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500">No orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700">{{ $orders->links() }}</div>
        </div>
    </div></div>
</x-app-layout>
