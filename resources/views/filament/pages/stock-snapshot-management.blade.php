<x-filament-panels::page>

    <div class="space-y-6">

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Snapshots</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                            {{ number_format($this->totalSnapshots) }}
                        </h3>
                    </div>
                    <div class="rounded-lg bg-blue-50 p-3 dark:bg-blue-500/10">
                        <x-heroicon-o-camera class="h-6 w-6 text-blue-600 dark:text-blue-400"/>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Automatic Snapshots</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                            {{ number_format($this->automaticSnapshots) }}
                        </h3>
                    </div>
                    <div class="rounded-lg bg-green-50 p-3 dark:bg-green-500/10">
                        <x-heroicon-o-calendar-days class="h-6 w-6 text-green-600 dark:text-green-400"/>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Manual Snapshots</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                            {{ number_format($this->manualSnapshots) }}
                        </h3>
                    </div>
                    <div class="rounded-lg bg-orange-50 p-3 dark:bg-orange-500/10">
                        <x-heroicon-o-hand-raised class="h-6 w-6 text-orange-600 dark:text-orange-400"/>
                    </div>
                </div>
            </div>

        </div>

        {{-- Snapshot Configuration --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        Snapshot Configuration
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Daily stock snapshot configuration.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-green-500"></span>
                    </span>
                    <span class="text-sm font-medium text-green-600 dark:text-green-400">
                        Schedule Configured
                    </span>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Snapshot Frequency</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">Daily</p>
                </div>

                <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Scheduled Time</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">23:59 WIB</p>
                </div>

                <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Timezone</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">Asia/Jakarta</p>
                </div>
            </div>

        </div>

        {{-- Snapshot History --}}
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                    Snapshot History
                </h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    View all saved stock snapshots.
                </p>
            </div>


            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3">Snapshot Date</th>
                            <th class="px-5 py-3">Time</th>
                            <th class="px-5 py-3">Type</th>
                            <th class="px-5 py-3">Notes</th>
                            <th class="px-5 py-3">Created By</th>
                            <th class="px-5 py-3 text-right">Details</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->snapshots as $snapshot)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">

                                <td class="whitespace-nowrap px-5 py-4 font-medium text-gray-900 dark:text-white">
                                    {{ \Carbon\Carbon::parse($snapshot->snapshot_date)->format('d M Y') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-gray-600 dark:text-gray-300">
                                    {{ $snapshot->snapshot_time }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($snapshot->type === 'automatic')
                                        <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-400">
                                            Automatic
                                        </span>
                                    @else
                                        <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                            Manual
                                        </span>
                                    @endif
                                </td>

                                <td class="min-w-48 px-5 py-4 text-gray-600 dark:text-gray-300">
                                    {{ $snapshot->notes ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-gray-600 dark:text-gray-300">
                                    {{ $snapshot->creator?->name ?? 'System' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        wire:click="openSnapshotDetails({{ $snapshot->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary-50 px-3 py-2 text-xs font-semibold text-primary-600 transition hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20"
                                    >
                                        <x-heroicon-o-eye class="h-4 w-4"/>
                                        View
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="exportSnapshot({{ $snapshot->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="exportSnapshot({{ $snapshot->id }})"
                                        class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-success-600 hover:text-success-700"
                                    >
                                        <span wire:loading.remove wire:target="exportSnapshot({{ $snapshot->id }})">
                                            Export Excel
                                        </span>

                                        <span wire:loading wire:target="exportSnapshot({{ $snapshot->id }})">
                                            Exporting...
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteSnapshot({{ $snapshot->id }})"
                                        wire:confirm="Are you sure you want to delete this snapshot? This action cannot be undone."
                                        class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-danger-600 hover:text-danger-700"
                                    >
                                        Delete
                                    </button>

                                    <span class="ml-2 text-xs text-gray-500 dark:text-gray-400">
                                        {{ number_format($snapshot->details_count) }} records
                                    </span>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-gray-500 dark:text-gray-400">
                                    No snapshot records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-700">
                {{ $this->snapshots->links() }}
            </div>

        </div>

    </div>

    
    


</x-filament-panels::page>
