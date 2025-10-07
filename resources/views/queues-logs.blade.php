<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Job Logs') }}
        </h2>
    </x-slot>

   @section('content')
        <div class="bg-gray-900 min-h-screen text-white p-6">
            <h1 class="text-2xl font-bold mb-4">Queue Job Logs</h1>

            <div class="overflow-auto rounded-lg shadow-lg border border-gray-700">
                <table class="min-w-full bg-gray-800">
                    <thead>
                        <tr class="text-left bg-gray-700 text-sm text-gray-300 uppercase tracking-wider">
                            <th class="px-4 py-2">ID</th>
                            <th class="px-4 py-2">Job Name</th>
                            <th class="px-4 py-2">Queue</th>
                            <th class="px-4 py-2">Payload</th>
                            <th class="px-4 py-2">Attempts</th>
                            <th class="px-4 py-2">Reserved At</th>
                            <th class="px-4 py-2">Created At</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        @forelse ($logs as $log)
                        <tr class="border-t border-gray-700 hover:bg-gray-700 transition">
                            <td class="px-4 py-2">{{ $log->id }}</td>
                            <td class="px-4 py-2">{{ json_decode($log->payload)->displayName ?? 'N/A' }}</td>
                            <td class="px-4 py-2">{{ $log->queue }}</td>
                            <td class="px-4 py-2 truncate max-w-xs">{{ Str::limit($log->payload, 50) }}</td>
                            <td class="px-4 py-2">{{ $log->attempts }}</td>
                            <td class="px-4 py-2">{{ $log->reserved_at ? \Carbon\Carbon::createFromTimestamp($log->reserved_at)->diffForHumans() : '-' }}</td>
                            <td class="px-4 py-2">{{ \Carbon\Carbon::createFromTimestamp($log->created_at)->toDateTimeString() }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-gray-400">No jobs found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endsection

</x-app-layout>
