
<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Report Header --}}
        <div>
            <h2 class="text-xl font-bold tracking-tight">
                Stock Movement Report
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Monitor stock changes based on historical stock snapshots.
            </p>
        </div>

        {{-- Filters --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-semibold">Report Filters</h3>

                <button
                    type="button"
                    wire:click="resetFilters"
                    class="text-sm font-medium text-primary-600 hover:underline"
                >
                    Reset Filters
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                {{-- From Date --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        From Date
                    </label>
                    <input
                        type="date"
                        wire:model.live="fromDate"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                </div>

                {{-- To Date --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        To Date
                    </label>
                    <input
                        type="date"
                        wire:model.live="toDate"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                </div>

                {{-- Month Order --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Month Order
                    </label>
                    <select
                        wire:model.live="filterMonthOrder"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="">All Months</option>

                        @foreach ($this->filterOptions['month_orders'] as $month)
                            <option value="{{ $month }}">
                                {{ $month }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Stock Category --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Stock Category
                    </label>
                    <select
                        wire:model.live="filterBucket"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="">All Categories</option>

                        @foreach ($this->filterOptions['buckets'] as $value => $label)
                            <option value="{{ $value }}">
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- PO --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        PO Number
                    </label>
                    <select
                        wire:model.live="filterPo"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="">All Purchase Orders</option>

                        @foreach ($this->filterOptions['purchase_orders'] as $po)
                            <option value="{{ $po }}">
                                {{ $po }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Article --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Article No.
                    </label>
                    <select
                        wire:model.live="filterArticle"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="">All Articles</option>

                        @foreach ($this->filterOptions['articles'] as $article)
                            <option value="{{ $article }}">
                                {{ $article }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Colour --}}
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Colour
                    </label>
                    <select
                        wire:model.live="filterColour"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="">All Colours</option>

                        @foreach ($this->filterOptions['colours'] as $colour)
                            <option value="{{ $colour }}">
                                {{ $colour }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>
        </div>

        {{-- Reporting Period --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-50 p-4 dark:bg-gray-800">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Reporting Period
                </p>
                <p class="mt-1 font-semibold">
                    {{ $fromDate ?: '-' }} to {{ $toDate ?: '-' }}
                </p>
            </div>

            <div class="text-sm text-gray-500 dark:text-gray-400">
                {{ $this->movementRows->total() }} records found
            </div>
        </div>

        {{-- Movement Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 p-5 dark:border-gray-700">
                <div>
                    <h3 class="font-semibold">Stock Movement Details</h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Opening and closing balances from stock snapshots
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1500px] text-sm">

                    <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th class="px-3 py-3 text-left">PO Number</th>
                            <th class="px-3 py-3 text-left">Month Order</th>
                            <th class="px-3 py-3 text-left">Article No.</th>
                            <th class="px-3 py-3 text-left">Article Name</th>
                            <th class="px-3 py-3 text-left">Colour</th>
                            <th class="px-3 py-3 text-center">Size</th>
                            <th class="px-3 py-3 text-left">Stock Category</th>
                            <th class="px-3 py-3 text-right">Opening Stock</th>
                            <th class="px-3 py-3 text-right">Closing Stock</th>
                            <th class="px-3 py-3 text-right">Increase</th>
                            <th class="px-3 py-3 text-right">Decrease</th>
                            <th class="px-3 py-3 text-right">Net Change</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                        @forelse ($this->movementRows as $row)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">

                                <td class="whitespace-nowrap px-3 py-3 font-medium">
                                    {{ $row->po_number }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3">
                                    {{ $row->order_month }}
                                    {{ $row->order_year }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3">
                                    {{ $row->article_no }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $row->article_name }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $row->colour_name }}
                                </td>

                                <td class="px-3 py-3 text-center">
                                    {{ $row->size }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3">
                                    @switch($row->bucket)
                                        @case('ready_inspection')
                                            Ready to Inspection
                                            @break

                                        @case('release_inspection')
                                            Release Inspection
                                            @break

                                        @case('repair')
                                            Repair Stock
                                            @break

                                        @default
                                            {{ $row->bucket }}
                                    @endswitch
                                </td>

                                <td class="px-3 py-3 text-right tabular-nums">
                                    {{ number_format($row->opening_stock) }}
                                </td>

                                <td class="px-3 py-3 text-right font-semibold tabular-nums">
                                    {{ number_format($row->closing_stock) }}
                                </td>

                                <td class="px-3 py-3 text-right tabular-nums text-success-600">
                                    {{ number_format($row->increase) }}
                                </td>

                                <td class="px-3 py-3 text-right tabular-nums text-danger-600">
                                    {{ number_format($row->decrease) }}
                                </td>

                                <td class="px-3 py-3 text-right font-semibold tabular-nums
                                    {{ $row->net_change > 0 ? 'text-success-600' : ($row->net_change < 0 ? 'text-danger-600' : '') }}">
                                    {{ $row->net_change > 0 ? '+' : '' }}{{ number_format($row->net_change) }}
                                </td>

                            </tr>

                        @empty
                            <tr>
                                <td colspan="12" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <x-filament::icon
                                            icon="heroicon-o-document-magnifying-glass"
                                            class="h-10 w-10 text-gray-400"
                                        />
                                        <p class="font-medium text-gray-600 dark:text-gray-300">
                                            No Stock Movement Data
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            No matching snapshot records found for the selected filters.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($this->movementRows->hasPages())
                <div class="border-t border-gray-200 p-4 dark:border-gray-700">
                    {{ $this->movementRows->links() }}
                </div>
            @endif

        </div>

        {{-- Report Notes --}}
        <div class="rounded-xl border border-dashed border-gray-300 p-4 dark:border-gray-700">
            <div class="flex gap-3">
                <x-filament::icon
                    icon="heroicon-o-information-circle"
                    class="mt-0.5 h-5 w-5 shrink-0 text-gray-500"
                />

                <div class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                    <p class="font-semibold text-gray-700 dark:text-gray-300">
                        Report Information
                    </p>

                    <ul class="mt-2 list-inside list-disc space-y-1">
                        <li>Opening Stock uses the latest snapshot before the From Date.</li>
                        <li>Closing Stock uses the latest snapshot on or before the To Date.</li>
                        <li>Increase and Decrease represent the positive and negative net balance differences, not gross transaction totals.</li>
                        <li>Historical data is read from Stock Snapshot records, not the current Stock Ledger.</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</x-filament-panels::page>
