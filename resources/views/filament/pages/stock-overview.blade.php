
<x-filament-panels::page>
    <div class="space-y-6">

        {{-- SUMMARY CARDS --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Stock Total
                </div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-900">
                    {{ number_format($this->stockSummary['total']) }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    Ready + Release + Repair
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Ready to Inspection
                </div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-900">
                    {{ number_format($this->stockSummary['ready']) }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    Menunggu proses Inspection
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Release Inspection
                </div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-900">
                    {{ number_format($this->stockSummary['release']) }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    Hasil PASS
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Repair Stock
                </div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-900">
                    {{ number_format($this->stockSummary['repair']) }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    Hasil Non-PASS
                </div>
            </div>

        </div>

        {{-- SEARCH AND FILTERS --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-4 py-4 sm:px-5">

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_260px_auto] lg:items-end">

                    {{-- SEARCH --}}
                    <div>
                        <label for="stock-search"
                            class="mb-1.5 block text-sm font-semibold text-gray-800">
                            Cari PO / Article / Colour
                        </label>

                        <input
                            id="stock-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Ketik nomor PO, article no, nama item, atau colour..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500"
                        />
                    </div>

                    {{-- MONTH ORDER FILTER --}}
                    <div>
                        <label for="month-order-filter"
                            class="mb-1.5 block text-sm font-semibold text-gray-800">
                            Month Order
                        </label>

                        <input
                            id="month-order-filter"
                            type="search"
                            wire:model.live.debounce.350ms="monthOrderFilter"
                            placeholder="Contoh: NOV 2026"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500"
                        />
                    </div>

                    {{-- ACTION BUTTONS --}}
                    <div class="flex items-center justify-end gap-2">

                        {{-- EXPORT EXCEL --}}
                        <button
                            type="button"
                            wire:click="exportStock"
                            wire:loading.attr="disabled"
                            wire:target="exportStock"
                            class="inline-flex h-9 shrink-0 flex-row items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 shadow-sm transition hover:bg-gray-50 hover:border-gray-400 disabled:cursor-wait disabled:opacity-60"
                        >

                            {{-- DOWNLOAD ICON --}}
                            <svg
                                wire:loading.remove
                                wire:target="exportStock"
                                xmlns="http://www.w3.org/2000/svg"
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="block h-4 w-4 shrink-0 text-gray-700"
                            >
                                <path d="M12 3v12" />
                                <path d="m7 10 5 5 5-5" />
                                <path d="M5 21h14" />
                            </svg>

                            {{-- LOADING ICON --}}
                            <svg
                                wire:loading
                                wire:target="exportStock"
                                xmlns="http://www.w3.org/2000/svg"
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                class="block h-4 w-4 shrink-0 animate-spin text-gray-700"
                            >
                                <circle
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                    opacity="0.25"
                                />
                                <path
                                    d="M4 12a8 8 0 0 1 8-8"
                                    stroke="currentColor"
                                    stroke-width="4"
                                />
                            </svg>

                            <span
                                wire:loading.remove
                                wire:target="exportStock"
                                class="whitespace-nowrap"
                            >
                                EXPORT EXCEL
                            </span>

                            <span
                                wire:loading
                                wire:target="exportStock"
                                class="whitespace-nowrap"
                            >
                                Preparing...
                            </span>

                        </button>

                        {{-- RESET --}}
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-4 text-xs font-medium text-gray-700 shadow-sm transition hover:border-gray-400 hover:bg-gray-50"
                        >
                            Reset
                        </button>

                    </div>

                </div>

                <div class="mt-3 text-xs text-gray-500">
                    Data diringkas berdasarkan PO + Month Order + Article + Colour.
                    Seluruh ukuran dijumlahkan; tidak ditampilkan per size.
                </div>

            </div>

            {{-- STOCK TABLE --}}
            <div class="overflow-x-auto">

                <table class="w-full min-w-[1040px] table-fixed text-sm">

                    <colgroup>
                        <col style="width: 16%">
                        <col style="width: 11%">
                        <col style="width: 13%">
                        <col style="width: 16%">
                        <col style="width: 13%">
                        <col style="width: 8%">
                        <col style="width: 8%">
                        <col style="width: 8%">
                        <col style="width: 8%">
                    </colgroup>

                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">PO Number</th>
                            <th class="px-3 py-3 text-left font-semibold">Month Order</th>
                            <th class="px-3 py-3 text-left font-semibold">Article No</th>
                            <th class="px-3 py-3 text-left font-semibold">Item</th>
                            <th class="px-3 py-3 text-left font-semibold">Colour</th>
                            <th class="px-3 py-3 text-right font-semibold">Stock Total</th>
                            <th class="px-3 py-3 text-right font-semibold">Ready</th>
                            <th class="px-3 py-3 text-right font-semibold">Release</th>
                            <th class="px-3 py-3 text-right font-semibold">Repair</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse ($this->stockRows as $row)

                            <tr class="transition hover:bg-gray-50">

                                <td class="break-words px-4 py-3 align-top font-medium text-gray-800">
                                    {{ $row->po_number }}
                                </td>

                                <td class="break-words whitespace-nowrap px-3 py-3 align-top text-gray-700">
                                    {{ $row->month_order_label }}
                                </td>

                                <td class="break-words px-3 py-3 align-top text-gray-700">
                                    {{ $row->article_no ?? '-' }}
                                </td>

                                <td class="break-words px-3 py-3 align-top text-gray-700">
                                    {{ $row->article_name ?? '-' }}
                                </td>

                                <td class="break-words px-3 py-3 align-top text-gray-700">
                                    {{ $row->colour_name ?? '-' }}
                                </td>

                                <td class="px-3 py-3 text-right align-top font-semibold tabular-nums text-gray-900">
                                    {{ number_format($row->stock_total) }}
                                </td>

                                <td class="px-3 py-3 text-right align-top tabular-nums text-gray-700">
                                    {{ number_format($row->ready_qty) }}
                                </td>

                                <td class="px-3 py-3 text-right align-top tabular-nums text-gray-700">
                                    {{ number_format($row->release_qty) }}
                                </td>

                                <td class="px-3 py-3 text-right align-top tabular-nums text-gray-700">
                                    {{ number_format($row->repair_qty) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="px-4 py-12 text-center">
                                    <div class="text-sm font-medium text-gray-700">
                                        Tidak ada data stok yang cocok
                                    </div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        Coba ubah kata pencarian atau Month Order.
                                    </div>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    {{-- TABLE TOTAL --}}
                    @if ($this->stockRows->isNotEmpty())

                        <tfoot class="border-t border-gray-200 bg-gray-50">

                            <tr>

                                <td colspan="5"
                                    class="px-4 py-3 text-right text-xs font-bold uppercase tracking-wide text-gray-700">
                                    Total hasil tabel
                                </td>

                                <td class="px-3 py-3 text-right font-bold tabular-nums text-gray-900">
                                    {{ number_format($this->stockRows->sum('stock_total')) }}
                                </td>

                                <td class="px-3 py-3 text-right font-semibold tabular-nums text-gray-700">
                                    {{ number_format($this->stockRows->sum('ready_qty')) }}
                                </td>

                                <td class="px-3 py-3 text-right font-semibold tabular-nums text-gray-700">
                                    {{ number_format($this->stockRows->sum('release_qty')) }}
                                </td>

                                <td class="px-3 py-3 text-right font-semibold tabular-nums text-gray-700">
                                    {{ number_format($this->stockRows->sum('repair_qty')) }}
                                </td>

                            </tr>

                        </tfoot>

                    @endif

                </table>

            </div>

            {{-- TABLE FOOTER --}}
            <div class="flex flex-col gap-1 border-t border-gray-200 px-4 py-3 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-5">

                <span>
                    {{ $this->stockRows->count() }}
                    kombinasi PO / Month Order / Article / Colour
                </span>

                <span>
                    Kartu ringkasan dan tabel mengikuti filter yang sama.
                </span>

            </div>

        </section>

    </div>
</x-filament-panels::page>
