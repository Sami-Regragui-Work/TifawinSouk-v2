<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Shop overview</x-slot>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
            @foreach ([
                'Users' => $stats['users'],
                'Products' => $stats['products'],
                'Categories' => $stats['categories'],
                'Orders' => $stats['orders'],
                'Revenue (DH)' => number_format($stats['revenue'], 2),
                'Low stock (≤ 5)' => $stats['low_stock'],
            ] as $label => $value)
                <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="text-2xl font-bold">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
            Orders by status:
            @foreach ($stats['orders_by_status'] as $status => $count)
                <span class="mr-3"><strong>{{ ucfirst($status) }}</strong>: {{ $count }}</span>
            @endforeach
        </p>
    </x-filament::section>
</x-filament-widgets::widget>
