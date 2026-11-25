<x-filament-panels::page>
    <div class="space-y-6">

        {{-- REPORT FILTER --}}
        <x-filament::section>
            <x-slot name="heading">
                Production Report Filter
            </x-slot>

            <x-slot name="description">
                Pilih kriteria untuk menampilkan akumulasi hasil produksi.
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                {{-- DATE RANGE --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Start Date
                    </label>
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        End Date
                    </label>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                </div>

                {{-- LINE --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Production Line
                    </label>
                    <select
                        wire:model.live="lineFilter"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <option value="">All Lines</option>
                        @foreach ($this->getLineOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- LORI --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Lori
                    </label>
                    <select
                        wire:model.live="loriFilter"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <option value="">All Lori</option>
                        @foreach ($this->getLoriOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                
{{-- PRODUCTION HOUR RANGE --}}
<div>
    <label class="mb-2 block text-sm font-medium">
        Production Hour
    </label>

    <div class="grid grid-cols-2 gap-2">
        {{-- FROM HOUR --}}
        <div>
            <label class="mb-1 block text-xs text-gray-500">
                From Hour
            </label>

            <select
                wire:model.live="startHourFilter"
                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
            >
                <option value="">Start</option>

                @foreach ($this->getHourOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- TO HOUR --}}
        <div>
            <label class="mb-1 block text-xs text-gray-500">
                To Hour
            </label>

            <select
                wire:model.live="endHourFilter"
                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
            >
                <option value="">End</option>

                @foreach ($this->getHourOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <p class="mt-2 text-xs text-gray-500">
        Kosongkan kedua pilihan untuk menampilkan semua jam.
    </p>
</div>


                {{-- BRAND --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Brand
                    </label>
                    <select
                        wire:model.live="brandFilter"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <option value="">All Brands</option>
                        @foreach ($this->getBrandOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- ITEM --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Item / Article
                    </label>
                    <select
                        wire:model.live="itemFilter"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <option value="">All Items</option>
                        @foreach ($this->getItemOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- COLOUR --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Colour
                    </label>
                    <select
                        wire:model.live="colourFilter"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <option value="">All Colours</option>
                        @foreach ($this->getColourOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

            </div>

            {{-- GROUPING OPTIONS --}}
<div class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
    <h3 class="mb-3 text-sm font-semibold">Group Report By</h3>

    <p class="mb-4 text-sm text-gray-500">
        Pilih satu atau beberapa dimensi untuk mengelompokkan laporan.
    </p>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="production_date">
            Production Date
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="line_name">
            Production Line
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="lori_number">
            Lori
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="hour_period">
            Production Hour
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="brand">
            Brand
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="article">
            Item / Article
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="colour">
            Colour
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="groupBy" value="size">
            Size
        </label>

    </div>
</div>

{{-- GROUPING ORDER --}}
<div class="mt-6 rounded-xl border border-gray-200 p-4 dark:border-gray-700">

    <div class="mb-4">
        <h3 class="text-sm font-semibold">Grouping Order</h3>
        <p class="text-sm text-gray-500">
            Atur urutan pengelompokan laporan menggunakan tombol naik dan turun.
        </p>
    </div>

    @php
        $groupLabels = [
            'production_date' => 'Production Date',
            'line_name' => 'Production Line',
            'lori_number' => 'Lori',
            'hour_period' => 'Production Hour',
            'brand' => 'Brand',
            'article' => 'Article',
            'colour' => 'Colour',
            'size' => 'Size',
        ];
    @endphp

    <div class="space-y-2">

        @forelse ($groupBy as $index => $group)
            <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">

                <span class="w-7 text-sm font-semibold text-gray-500">
                    {{ $index + 1 }}.
                </span>

                <span class="flex-1 text-sm font-medium">
                    {{ $groupLabels[$group] ?? $group }}
                </span>

                <button
                    type="button"
                    wire:click="moveGroupUp({{ $index }})"
                    @disabled($index === 0)
                    class="rounded-lg border px-3 py-1.5 text-sm disabled:opacity-30">
                    ↑
                </button>

                <button
                    type="button"
                    wire:click="moveGroupDown({{ $index }})"
                    @disabled($index === count($groupBy) - 1)
                    class="rounded-lg border px-3 py-1.5 text-sm disabled:opacity-30">
                    ↓
                </button>

                <button
                    type="button"
                    wire:click="removeGroup('{{ $group }}')"
                    class="rounded-lg border border-danger-300 px-3 py-1.5 text-sm text-danger-600">
                    Remove
                </button>

            </div>
        @empty
            <div class="rounded-lg bg-gray-50 p-4 text-center text-sm text-gray-500 dark:bg-gray-800">
                No grouping selected.
            </div>
        @endforelse

    </div>
</div>  

        {{-- REPORT VIEW --}}
        <div class="mt-5">
            <label class="mb-2 block text-sm font-medium">Report View</label>

            <select wire:model.live="viewMode"
                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 md:w-64">
                <option value="matrix">Matrix View</option>
                <option value="detail">Detail View</option>
            </select>
        </div>

                    <div class="mt-5 flex justify-end gap-3">

            <x-filament::button
                wire:click="exportExcel"
                color="success"
                icon="heroicon-o-document-arrow-down"
            >
                Export Excel
            </x-filament::button>

            <x-filament::button
                tag="a"
                :href="route('production-report.print', [
                    'startDate' => $this->startDate,
                    'endDate' => $this->endDate,
                    'lineFilter' => $this->lineFilter,
                    'loriFilter' => $this->loriFilter,
                    'startHourFilter' => $this->startHourFilter,
                    'endHourFilter' => $this->endHourFilter,
                    'brandFilter' => $this->brandFilter,
                    'itemFilter' => $this->itemFilter,
                    'colourFilter' => $this->colourFilter,
                    'viewMode' => $this->viewMode,
                ])"
                target="_blank"
                color="primary"
                icon="heroicon-o-printer"
            >
                Print Report
            </x-filament::button>

            <x-filament::button
                wire:click="resetFilters"
                color="gray"
                icon="heroicon-o-arrow-path"
            >
                Reset Filters
            </x-filament::button>

        </div>
        </x-filament::section>

        {{-- REPORT RESULT PLACEHOLDER --}}
        <x-filament::section>
            <x-slot name="heading">
                Production Report Result
            </x-slot>

            @php
    $summary = $this->getReportSummary();
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

    <div class="rounded-xl bg-primary-50 p-5 dark:bg-primary-950">
        <div class="text-sm text-gray-500">Total Production</div>
        <div class="mt-2 text-2xl font-bold">
            {{ number_format($summary['total_quantity']) }}
        </div>
        <div class="text-xs text-gray-500">Pairs</div>
    </div>

    <div class="rounded-xl bg-gray-50 p-5 dark:bg-gray-800">
        <div class="text-sm text-gray-500">Scan Transactions</div>
        <div class="mt-2 text-2xl font-bold">
            {{ number_format($summary['total_transactions']) }}
        </div>
        <div class="text-xs text-gray-500">Log records</div>
    </div>

    <div class="rounded-xl bg-gray-50 p-5 dark:bg-gray-800">
        <div class="text-sm text-gray-500">Total Item / Size</div>
        <div class="mt-2 text-2xl font-bold">
            {{ number_format($summary['total_item_sizes']) }}
        </div>
        <div class="text-xs text-gray-500">Unique item sizes</div>
    </div>

    <div class="rounded-xl bg-gray-50 p-5 dark:bg-gray-800">
        <div class="text-sm text-gray-500">Production Receipts</div>
        <div class="mt-2 text-2xl font-bold">
            {{ number_format($summary['total_receipts']) }}
        </div>
        <div class="text-xs text-gray-500">Receipt documents</div>
    </div>

</div>
        </x-filament::section>

    </div>
    @if ($viewMode === 'matrix')
    {{-- PRODUCTION MATRIX REPORT --}}
    <x-filament::section>
        <x-slot name="heading">
            Production Matrix
        </x-slot>

        <x-slot name="description">
            Production quantity by Article, Colour, and Size.
        </x-slot>

    @php
    $matrix = $this->getMatrixReport();

    $visibleSizes = $matrix['sizes'];
    @endphp

    
<div class="overflow-x-auto">
    <table class="w-full min-w-[1550px] table-fixed border-collapse text-xs">
        <colgroup>
            <col style="width: 90px;">
            <col style="width: 190px;">
            <col style="width: 160px;">
            <col style="width: 120px;">

            @foreach ($visibleSizes as $size)
                <col style="width: 44px;">
            @endforeach

            <col style="width: 75px;">
        </colgroup>

        <thead>
            <tr class="bg-gray-100 dark:bg-gray-800">
                <th class="border px-2 py-2 text-center">Brand</th>
                <th class="border px-2 py-2 text-center">Item</th>
                <th class="border px-2 py-2 text-center">Colour</th>
                <th class="border px-2 py-2 text-center">Article</th>

                @foreach ($visibleSizes as $size)
                    <th class="border px-1 py-2 text-center">{{ $size }}</th>
                @endforeach

                <th class="border px-2 py-2 text-center">Total</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($matrix['rows'] as $row)
                <tr class="align-middle hover:bg-gray-50 dark:hover:bg-gray-800">
                    <td class="border px-2 py-2 text-center whitespace-normal break-words">
                        {{ $row['brand'] }}
                    </td>

                    <td class="border px-2 py-2 whitespace-normal break-words">
                        {{ $row['item'] }}
                    </td>

                    <td class="border px-2 py-2 whitespace-normal break-words">
                        {{ $row['colour'] }}
                    </td>

                    <td class="border px-2 py-2 text-center whitespace-nowrap">
                        {{ $row['article'] }}
                    </td>

                    @foreach ($visibleSizes as $size)
                        <td class="border px-1 py-2 text-center whitespace-nowrap">
                            {{ ($row['sizes'][$size] ?? 0) == 0 ? '' : number_format($row['sizes'][$size]) }}
                        </td>
                    @endforeach

                    <td class="border px-2 py-2 text-center font-semibold whitespace-nowrap">
                        {{ number_format($row['total']) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($visibleSizes) + 5 }}"
                        class="border px-3 py-6 text-center text-gray-500">
                        No production data found.
                    </td>
                </tr>
            @endforelse
        </tbody>

        <tfoot>
            <tr class="bg-gray-100 font-bold dark:bg-gray-800">
                <td colspan="4" class="border px-2 py-2 text-right">
                    GRAND TOTAL
                </td>

                @foreach ($visibleSizes as $size)
                    <td class="border px-1 py-2 text-center">
                        {{ number_format($matrix['size_totals'][$size]) }}
                    </td>
                @endforeach

                <td class="border px-2 py-2 text-center">
                    {{ number_format($matrix['grand_total']) }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>

</x-filament::section>
    @else

{{-- PRODUCTION DETAIL REPORT --}}
<x-filament::section>
    <x-slot name="heading">
        Production Detail
    </x-slot>

    <x-slot name="description">
        Individual production scanning transactions.
    </x-slot>

    @php
        $details = $this->getDetailReport();
    @endphp

    <div class="overflow-x-auto">
        <table class="w-full whitespace-nowrap text-sm">
            <thead>
                <tr class="bg-gray-100 dark:bg-gray-800">
                    <th class="border px-3 py-2">No.</th>
                    <th class="border px-3 py-2">Production Date</th>
                    <th class="border px-3 py-2">Hour</th>
                    <th class="border px-3 py-2">Line</th>
                    <th class="border px-3 py-2">Lori</th>
                    <th class="border px-3 py-2">Brand</th>
                    <th class="border px-3 py-2">Item</th>
                    <th class="border px-3 py-2">Article</th>
                    <th class="border px-3 py-2">Colour</th>
                    <th class="border px-3 py-2">Size</th>
                    <th class="border px-3 py-2">Barcode</th>
                    <th class="border px-3 py-2">Quantity</th>
                    <th class="border px-3 py-2">Method</th>
                    <th class="border px-3 py-2">Input By</th>
                    <th class="border px-3 py-2">Scanned At</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($details as $index => $log)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="border px-3 py-2">
                            {{ $details->firstItem() + $index }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->productionReceipt?->production_date?->format('d/m/Y') ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ substr($log->productionReceipt?->hour_period ?? '', 0, 5) }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->productionReceipt?->line_name ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->productionReceipt?->lori_number ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->item?->article?->brand?->brand_name ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->item?->article?->articleName?->article_name ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->item?->article?->article_no ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->item?->articleColour?->colour_name ?? '-' }}
                        </td>

                        <td class="border px-3 py-2 text-center">
                            {{ $log->item?->size ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->barcode ?? '-' }}
                        </td>

                        <td class="border px-3 py-2 text-right font-semibold">
                            {{ number_format($log->quantity) }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->input_method }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->inputBy?->name ?? '-' }}
                        </td>

                        <td class="border px-3 py-2">
                            {{ $log->scanned_at?->format('d/m/Y H:i:s') ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="border px-3 py-6 text-center text-gray-500">
                            No production transactions found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $details->links() }}
    </div>
</x-filament::section>

@endif
</x-filament-panels::page>
