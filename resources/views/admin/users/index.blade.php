<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Users (admin)</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-4"><a href="{{ route('admin.users.create') }}" class="bg-blue-500 text-white px-4 py-2 rounded">Add user</a></div>
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr class="[&_th]:px-6 [&_th]:py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">
                    <th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Role</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($users as $user)
                    <tr class="[&_td]:px-6 [&_td]:py-4 text-sm text-gray-900 dark:text-gray-100">
                        <td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->phone }}</td>
                        <td>{{ $user->address }}</td><td>{{ $user->role?->name }}</td>
                        <td class="space-x-3">
                            <a href="{{ route('admin.users.show', $user) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">View</a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Edit</a>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                      onsubmit="return confirm('Delete this user?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:text-red-900 font-medium">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700">{{ $users->links() }}</div>
        </div>
    </div></div>
</x-app-layout>
