<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Release Inspection Matrix</h2>
                    <p class="mt-1 text-xs text-gray-500">Saldo stok yang belum diproses Inspection, dikelompokkan per PO, Month Order, Article, dan Colour. Ukuran 28–47.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="$toggle('showSizeSettings')"
                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                        {{ $showSizeSettings ? 'Tutup Pengaturan Size' : 'Tampilkan / Sembunyikan Size' }}
                    </button>
                    <button type="button" wire:click="showAllSizes"
                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                        Tampilkan Semua
                    </button>
                </div>
            </div>

            @if ($showSizeSettings)
                <div class="mb-4 rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">Pilih kolom size yang ingin ditampilkan</div>
                    <div class="flex flex-wrap gap-x-4 gap-y-2">
                        @foreach ($this->sizes as $size)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" value="{{ $size }}" wire:click="toggleSize({{ $size }})"
                                    @checked(! in_array($size, $hiddenSizes, true))
                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                {{ $size }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Cari PO / Article / Colour</label>
                    <input type="search" wire:model.live.debounce.350ms="search" placeholder="Ketik kata kunci..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Month Order</label>
                    <input type="text" wire:model.live.debounce.350ms="monthOrderFilter" placeholder="Contoh: NOV 2026"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">PO Number</label>
                    <input type="text" wire:model.live.debounce.350ms="poFilter" placeholder="Filter PO..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Article No</label>
                    <input type="text" wire:model.live.debounce.350ms="articleFilter" placeholder="Filter Article..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Colour</label>
                    <input type="text" wire:model.live.debounce.350ms="colourFilter" placeholder="Filter Colour..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
            </div>
            <div class="mt-3 flex justify-end">
                <button type="button" wire:click="resetFilters"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                    Reset Filter
                </button>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-1 border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Detail Release Inspection</h3>
                    <p class="mt-1 text-xs text-gray-500">Qty diambil dari saldo bucket Release Inspection pada Stock Ledger.</p>
                </div>
                <span class="text-xs text-gray-500">{{ $this->stockRows->count() }} baris</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead style="display: table-header-group !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important;">
                        <tr style="display: table-row !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important;">
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: left;" class="sticky left-0 z-20 min-w-[170px] border border-sky-700 px-3 py-2">ITEM</th>
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: left;" class="min-w-[150px] border border-sky-700 px-3 py-2">COLOR</th>
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: left;" class="min-w-[115px] border border-sky-700 px-3 py-2">NO ARTICLE</th>
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: left;" class="min-w-[180px] border border-sky-700 px-3 py-2">NO PO</th>
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: left;" class="min-w-[110px] border border-sky-700 px-3 py-2">MONTH ORDER</th>
                            @foreach ($this->sizes as $size)
                                @if (! in_array($size, $hiddenSizes, true))
                                    <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: center;" class="w-10 min-w-[42px] border border-sky-700 px-1 py-2">{{ $size }}</th>
                                @endif
                            @endforeach
                            <th style="display: table-cell !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important; font-weight: 700; text-align: center;" class="w-16 min-w-[64px] border border-sky-700 px-2 py-2">TTL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->stockRows as $row)
                            <tr class="odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800">
                                <td class="sticky left-0 z-10 border border-gray-200 bg-inherit px-3 py-2 font-medium text-gray-900 dark:border-gray-700 dark:text-white">{{ $row->article_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->colour_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 font-medium dark:border-gray-700">{{ $row->article_no ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->po_number }}</td>
                                <td class="border border-gray-200 px-3 py-2 font-medium dark:border-gray-700">{{ $row->month_order_label ?: '-' }}</td>
                                @foreach ($this->sizes as $size)
                                    @if (! in_array($size, $hiddenSizes, true))
                                        <td class="border border-gray-200 px-1 py-2 text-center tabular-nums dark:border-gray-700">{{ $row->sizes[$size] ?: '-' }}</td>
                                    @endif
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums dark:border-gray-700">{{ number_format($row->total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 6 + (20 - count($hiddenSizes)) }}" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada saldo Release Inspection yang sesuai dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($this->stockRows->isNotEmpty())
                        <tfoot class="bg-sky-50 font-bold text-gray-900 dark:bg-gray-800 dark:text-white">
                            <tr>
                                <td colspan="5" class="border border-gray-200 px-3 py-3 text-right dark:border-gray-700">TOTAL</td>
                                @foreach ($this->sizes as $size)
                                    @if (! in_array($size, $hiddenSizes, true))
                                        <td class="border border-gray-200 px-1 py-3 text-center tabular-nums dark:border-gray-700">{{ number_format($this->grandTotal['sizes'][$size] ?? 0) }}</td>
                                    @endif
                                @endforeach
                                <td class="border border-gray-200 px-2 py-3 text-center tabular-nums dark:border-gray-700">{{ number_format($this->grandTotal['total']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
