<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-xl border border-orange-200 bg-white p-4 shadow-sm dark:border-orange-700 dark:bg-orange-900">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-orange-950 dark:text-white">Stock Total Matrix</h2>
                    <p class="mt-1 text-xs text-orange-500">Saldo keseluruhan per PO, Month Order, Article, dan Colour</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="$toggle('showSizeSettings')"
                        class="rounded-lg border border-orange-300 px-3 py-2 text-sm font-medium text-orange-700 hover:bg-orange-50 dark:border-orange-600 dark:text-orange-200 dark:hover:bg-orange-800">
                        {{ $showSizeSettings ? 'Tutup Pengaturan Size' : 'Tampilkan / Sembunyikan Size' }}
                    </button>
                    <button type="button" wire:click="showAllSizes"
                        class="rounded-lg border border-orange-300 px-3 py-2 text-sm font-medium text-orange-700 hover:bg-orange-50 dark:border-orange-600 dark:text-orange-200 dark:hover:bg-orange-800">
                        Tampilkan Semua
                    </button>
                </div>
            </div>

            @if ($showSizeSettings)
                <div class="mb-4 rounded-lg bg-orange-50 p-3 dark:bg-orange-800">
                    <div class="mb-2 text-sm font-semibold text-orange-700 dark:text-orange-200">Pilih kolom size yang ingin ditampilkan</div>
                    <div class="flex flex-wrap gap-x-4 gap-y-2">
                        @foreach ($this->sizes as $size)
                            <label class="inline-flex items-center gap-2 text-sm text-orange-700 dark:text-orange-200">
                                <input type="checkbox" value="{{ $size }}"
                                    wire:click="toggleSize({{ $size }})"
                                    @checked(! in_array($size, $hiddenSizes, true))
                                    class="rounded border-orange-300 text-primary-600 focus:ring-primary-500">
                                {{ $size }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-orange-600 dark:text-orange-300">Cari PO / Article / Colour</label>
                    <input type="search" wire:model.live.debounce.350ms="search"
                        placeholder="Ketik kata kunci..."
                        class="w-full rounded-lg border-orange-300 text-sm shadow-sm dark:border-orange-600 dark:bg-orange-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-orange-600 dark:text-orange-300">Month Order</label>
                    <input type="text" wire:model.live.debounce.350ms="monthOrderFilter" placeholder="Contoh: NOV 2026"
                        class="w-full rounded-lg border-orange-300 text-sm shadow-sm dark:border-orange-600 dark:bg-orange-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-orange-600 dark:text-orange-300">PO Number</label>
                    <input type="text" wire:model.live.debounce.350ms="poFilter" placeholder="Filter PO..."
                        class="w-full rounded-lg border-orange-300 text-sm shadow-sm dark:border-orange-600 dark:bg-orange-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-orange-600 dark:text-orange-300">Article No</label>
                    <input type="text" wire:model.live.debounce.350ms="articleFilter" placeholder="Filter Article..."
                        class="w-full rounded-lg border-orange-300 text-sm shadow-sm dark:border-orange-600 dark:bg-orange-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-orange-600 dark:text-orange-300">Colour</label>
                    <input type="text" wire:model.live.debounce.350ms="colourFilter" placeholder="Filter Colour..."
                        class="w-full rounded-lg border-orange-300 text-sm shadow-sm dark:border-orange-600 dark:bg-orange-800">
                </div>
            </div>
            <div class="mt-3 flex justify-end">
                <button type="button" wire:click="resetFilters"
                    class="rounded-lg border border-orange-300 px-4 py-2 text-sm font-medium text-orange-700 shadow-sm hover:bg-orange-50 dark:border-orange-600 dark:text-orange-200 dark:hover:bg-orange-800">
                    Reset Filter
                </button>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-orange-200 bg-white shadow-sm dark:border-orange-700 dark:bg-orange-900">
            <div class="flex flex-col gap-1 border-b border-orange-200 px-4 py-3 dark:border-orange-700 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-sm font-semibold text-orange-900 dark:text-white">Detail Stock Total</h3>
                <span class="text-xs text-orange-500">{{ $this->stockRows->count() }} baris</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead class="bg-orange-500 text-orange-950">
                        <tr>
                            <th class="sticky left-0 z-20 min-w-[170px] border border-orange-600 bg-orange-500 px-3 py-2 text-left">ITEM</th>
                            <th class="min-w-[150px] border border-orange-600 px-3 py-2 text-left">COLOR</th>
                            <th class="min-w-[115px] border border-orange-600 px-3 py-2 text-left">NO ARTICLE</th>
                            <th class="min-w-[180px] border border-orange-600 px-3 py-2 text-left">NO PO</th>
                            <th class="min-w-[110px] border border-orange-600 px-3 py-2 text-left">MONTH ORDER</th>
                            @foreach ($this->sizes as $size)
                                @if (! in_array($size, $hiddenSizes, true))
                                    <th class="w-10 min-w-[42px] border border-orange-600 px-1 py-2 text-center">{{ $size }}</th>
                                @endif
                            @endforeach
                            <th class="w-16 min-w-[64px] border border-orange-600 px-2 py-2 text-center">TTL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->stockRows as $row)
                            <tr class="odd:bg-white even:bg-orange-50 dark:odd:bg-orange-900 dark:even:bg-orange-800">
                                <td class="sticky left-0 z-10 border border-orange-200 bg-inherit px-3 py-2 font-medium text-orange-900 dark:border-orange-700 dark:text-white">{{ $row->article_name ?: '-' }}</td>
                                <td class="border border-orange-200 px-3 py-2 dark:border-orange-700">{{ $row->colour_name ?: '-' }}</td>
                                <td class="border border-orange-200 px-3 py-2 font-medium dark:border-orange-700">{{ $row->article_no ?: '-' }}</td>
                                <td class="border border-orange-200 px-3 py-2 dark:border-orange-700">{{ $row->po_number }}</td>
                                <td class="border border-orange-200 px-3 py-2 font-medium dark:border-orange-700">{{ $row->month_order_label ?: '-' }}</td>
                                @foreach ($this->sizes as $size)
                                    @if (! in_array($size, $hiddenSizes, true))
                                        <td class="border border-orange-200 px-1 py-2 text-center tabular-nums dark:border-orange-700">{{ $row->sizes[$size] ?: '-' }}</td>
                                    @endif
                                @endforeach
                                <td class="border border-orange-200 px-2 py-2 text-center font-bold tabular-nums dark:border-orange-700">{{ number_format($row->total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 6 + (20 - count($hiddenSizes)) }}" class="px-4 py-8 text-center text-sm text-orange-500">Belum ada data Stock Total yang sesuai dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($this->stockRows->isNotEmpty())
                        <tfoot class="bg-orange-50 font-bold text-orange-900 dark:bg-orange-800 dark:text-white">
                            <tr>
                                <td colspan="5" class="border border-orange-200 px-3 py-3 text-right dark:border-orange-700">TOTAL</td>
                                @foreach ($this->sizes as $size)
                                    @if (! in_array($size, $hiddenSizes, true))
                                        <td class="border border-orange-200 px-1 py-3 text-center tabular-nums dark:border-orange-700">{{ $this->grandTotal['sizes'][$size] ?: '-' }}</td>
                                    @endif
                                @endforeach
                                <td class="border border-orange-200 px-2 py-3 text-center tabular-nums dark:border-orange-700">{{ number_format($this->grandTotal['total']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div class="border-t border-orange-200 px-4 py-3 text-xs text-orange-500 dark:border-orange-700">
                <p>Catatan: Data yang ditampilkan di atas merupakan hasil filter yang diterapkan. Silakan gunakan kolom pencarian dan filter untuk menyesuaikan tampilan data sesuai kebutuhan Anda.</p>
            </div>
        </section>
    </div>
</x-filament-panels::page>
