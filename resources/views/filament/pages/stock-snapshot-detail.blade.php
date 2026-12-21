
<x-filament-panels::page>

    <div class="w-full max-w-none space-y-6">

        {{-- Back Button --}}
        <div>
            <a
                href="{{ \App\Filament\Pages\StockSnapshotManagement::getUrl() }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400"
            >
                <x-heroicon-o-arrow-left class="h-4 w-4"/>
                Back to Snapshot History
            </a>
        </div>

        {{-- Snapshot Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        Stock Snapshot Detail
                    </h2>

                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Snapshot #{{ $this->selectedSnapshot->id }}
                    </p>
                </div>

                <span class="rounded-full px-3 py-1 text-xs font-semibold
                    {{ $this->selectedSnapshot->type === 'automatic'
                        ? 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400'
                        : 'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400' }}">
                    {{ ucfirst($this->selectedSnapshot->type) }}
                </span>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Snapshot Date</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                        {{ $this->selectedSnapshot->snapshot_date->format('d M Y') }}
                    </p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Snapshot Time</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                        {{ $this->selectedSnapshot->snapshot_time }}
                    </p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Records</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                        {{ number_format($this->selectedSnapshot->details_count) }}
                    </p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Created By</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                        {{ $this->selectedSnapshot->creator?->name ?? 'System' }}
                    </p>
                </div>

            </div>

            <div class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                <span class="font-semibold">Notes:</span>
                {{ $this->selectedSnapshot->notes ?: '-' }}
            </div>

        </div>

        {{-- Bucket Navigation --}}
        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="flex flex-wrap gap-2">

                @php
                    $bucketTabs = [
                        'all' => 'All Stock',
                        'ready_inspection' => 'Ready Inspection',
                        'release_inspection' => 'Release Inspection',
                        'repair' => 'Repair',
                    ];
                @endphp

                @foreach ($bucketTabs as $key => $label)
                    <button
                        type="button"
                        wire:click="selectBucket('{{ $key }}')"
                        class="rounded-lg px-4 py-2.5 text-sm font-semibold transition
                            {{ $selectedBucket === $key
                                ? 'bg-primary-600 text-white shadow-sm'
                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach

            </div>

        </div>

        {{-- Matrix Summary --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Total Matrix Rows
                </p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($this->snapshotMatrixTotalRows) }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Total Quantity
                </p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($this->snapshotMatrixTotalQuantity) }}
                </p>
            </div>

        </div>

        {{-- Matrix Table --}}
        <div class="w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="w-full overflow-x-auto">

                <table class="w-full min-w-[1800px] border-collapse text-sm">
                    <colgroup>
                        <col style="width: 190px;">
                        <col style="width: 110px;">
                        <col style="width: 130px;">
                        <col style="width: 210px;">
                        <col style="width: 200px;">

                        @if ($selectedBucket === 'all')
                            <col style="width: 150px;">
                        @endif

                        @foreach (range(28, 47) as $size)
                            <col style="width: 60px;">
                        @endforeach

                        <col style="width: 90px;">
                    </colgroup>

                    <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <tr class="text-center uppercase">

                            <th class="sticky left-0 z-20 min-w-[170px] border-b border-r border-gray-200 bg-gray-100 px-3 py-3 text-left dark:border-gray-700 dark:bg-gray-800">
                                PO Number
                            </th>

                            <th class="min-w-[100px] border-b border-gray-200 px-3 py-3 dark:border-gray-700">
                                Month Order
                            </th>

                            <th class="min-w-[120px] border-b border-gray-200 px-3 py-3 dark:border-gray-700">
                                Article No.
                            </th>

                            <th class="min-w-[180px] border-b border-gray-200 px-3 py-3 text-left dark:border-gray-700">
                                Article Name
                            </th>

                            <th class="min-w-[180px] border-b border-gray-200 px-3 py-3 text-left dark:border-gray-700">
                                Colour
                            </th>

                            @if ($selectedBucket === 'all')
                                <th class="min-w-[140px] border-b border-gray-200 px-3 py-3 dark:border-gray-700">
                                    Bucket
                                </th>
                            @endif

                            @foreach (range(28, 47) as $size)
                                <th class="border-b border-gray-200 px-2 py-3 text-center whitespace-nowrap dark:border-gray-700">
                                    {{ $size }}
                                </th>
                            @endforeach

                            <th class="w-20 min-w-20 border-b border-gray-200 bg-blue-50 px-2 py-3 font-bold text-blue-700 dark:border-gray-700 dark:bg-blue-500/10 dark:text-blue-400">
                                TTL
                            </th>

                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                        @forelse ($this->snapshotMatrixRows as $row)

                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">

                                <td class="sticky left-0 z-10 border-r border-gray-200 bg-white px-3 py-3 font-medium text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    {{ $row->po_number }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 text-center text-gray-600 dark:text-gray-300">
                                    {{ strtoupper(substr($row->order_month, 0, 3)) }}
                                    {{ $row->order_year }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 text-center text-gray-900 dark:text-white">
                                    {{ $row->article_no ?? '-' }}
                                </td>

                                <td class="px-3 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $row->article_name ?? '-' }}
                                </td>

                                <td class="px-3 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $row->colour_name ?? '-' }}
                                </td>

                                @if ($selectedBucket === 'all')
                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        @php
                                            $bucketLabel = match ($row->bucket) {
                                                'ready_inspection' => 'Ready Inspection',
                                                'release_inspection' => 'Release Inspection',
                                                'repair' => 'Repair',
                                                default => $row->bucket,
                                            };
                                        @endphp

                                        <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                            {{ $bucketLabel }}
                                        </span>
                                    </td>
                                @endif

                                @foreach (range(28, 47) as $size)
                                    <td class="px-2 py-3 text-center whitespace-nowrap tabular-nums text-gray-700 dark:text-gray-300">
                                        {{ $row->sizes[$size] > 0 ? number_format($row->sizes[$size]) : '-' }}
                                    </td>
                                @endforeach

                                <td class="bg-blue-50 px-2 py-3 text-right font-bold tabular-nums text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                    {{ number_format($row->total) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td
                                    colspan="{{ $selectedBucket === 'all' ? 27 : 26 }}"
                                    class="px-4 py-10 text-center text-gray-500 dark:text-gray-400"
                                >
                                    No snapshot details found for this bucket.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    @if ($this->snapshotMatrixRows->isNotEmpty())
                        <tfoot class="bg-gray-100 font-bold text-gray-900 dark:bg-gray-800 dark:text-white">
                            <tr>

                                <td
                                    colspan="{{ $selectedBucket === 'all' ? 6 : 5 }}"
                                    class="px-3 py-3 text-right"
                                >
                                    GRAND TOTAL
                                </td>

                                @foreach (range(28, 47) as $size)
                                    <td class="px-1 py-3 text-right tabular-nums">
                                        {{ number_format(
                                            $this->snapshotMatrixRows->sum(
                                                fn ($row) => $row->sizes[$size]
                                            )
                                        ) }}
                                    </td>
                                @endforeach

                                <td class="bg-blue-100 px-2 py-3 text-right tabular-nums text-blue-800 dark:bg-blue-500/20 dark:text-blue-300">
                                    {{ number_format($this->snapshotMatrixTotalQuantity) }}
                                </td>

                            </tr>
                        </tfoot>
                    @endif

                </table>

            </div>

        </div>

    </div>

</x-filament-panels::page>
