<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">TifawinSouk - Categories</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if ($categories->count())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($categories as $category)
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-5">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                <a href="{{ route('products.index', ['category' => $category->id]) }}">{{ $category->title }}</a>
                            </h3>
                            @if ($category->description)
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">{{ $category->description }}</p>
                            @endif
                            <p class="text-sm text-gray-500 mt-3">{{ $category->products_count }} product(s)</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-600 dark:text-gray-400">No categories yet.</p>
            @endif
        </div>
    </div>
</x-app-layout>
