<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Repair Stock</div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ number_format($this->stockSummary['repair']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Saldo Repair saat ini</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pending Re-Inspection</div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ number_format($this->stockSummary['pending']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Sudah diajukan dan dikunci</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Available to Submit</div>
                <div class="mt-2 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ number_format($this->stockSummary['available']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Repair Stock dikurangi Pending</div>
            </div>
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">Filter Repair Stock</h2>
                <p class="mt-1 text-xs text-gray-500">Cari saldo berdasarkan PO, Month Order, Article, dan Colour.</p>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Cari</label>
                    <input type="search" wire:model.live.debounce.350ms="search" placeholder="PO / Article / Colour..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Month Order</label>
                    <input type="text" wire:model.live.debounce.350ms="monthOrderFilter" placeholder="NOV 2026"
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
                <button type="button" wire:click="resetFilters" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">Reset Filter</button>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'all' => 'ALL REPAIR',
                        'bongkar' => 'BONGKAR',
                        'b_grade' => 'B-GRADE',
                        'inspect_100' => 'INSPECT 100%',
                    ] as $tab => $label)
                        <button type="button" wire:click="$set('activeTab', '{{ $tab }}')"
                            class="rounded-lg px-4 py-2 text-xs font-bold {{ $activeTab === $tab ? 'bg-sky-700 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <a href="{{ \App\Filament\Pages\ReinspectionBatch::getUrl() }}"
                   style="display:inline-flex;align-items:center;justify-content:center;background:#0369a1;color:#fff;font-size:12px;font-weight:700;padding:11px 16px;border-radius:8px;text-decoration:none;white-space:nowrap;">
                    + BUAT PENGAJUAN RE-INSPECTION
                </a>
            </div>
            <p class="mt-2 text-xs text-gray-500">ALL REPAIR menampilkan akumulasi. Tab jenis repair menampilkan stok sesuai hasil Inspection dan pengajuan hanya untuk jenis tersebut.</p>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-1 border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Detail {{ ['all' => 'ALL REPAIR', 'bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'][$activeTab] }}</h3>
                    <p class="mt-1 text-xs text-gray-500">{{ $activeTab === 'all' ? 'Akumulasi seluruh jenis Repair Stock.' : 'Saldo tersedia untuk jenis repair ini.' }} Pengajuan dapat memuat beberapa item sekaligus.</p>
                </div>
                <span class="text-xs text-gray-500">{{ $this->stockRows->count() }} baris</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead style="display: table-header-group !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important;">
                        <tr style="display: table-row !important; visibility: visible !important; background-color: #0369a1 !important; color: #ffffff !important;">
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="sticky left-0 z-20 min-w-[160px] border border-sky-700 px-3 py-2 text-left">ITEM</th>
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="min-w-[145px] border border-sky-700 px-3 py-2 text-left">COLOR</th>
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="min-w-[115px] border border-sky-700 px-3 py-2 text-left">NO ARTICLE</th>
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="min-w-[175px] border border-sky-700 px-3 py-2 text-left">NO PO</th>
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="min-w-[105px] border border-sky-700 px-3 py-2 text-left">MONTH ORDER</th>
                            @foreach ($this->sizes as $size)
                                <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="w-10 min-w-[42px] border border-sky-700 px-1 py-2 text-center">{{ $size }}</th>
                            @endforeach
                            <th style="display:table-cell!important;visibility:visible!important;background:#0369a1!important;color:#fff!important" class="w-16 min-w-[64px] border border-sky-700 px-2 py-2 text-center">TTL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->stockRows as $row)
                            <tr class="{{ 'odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800' }}">
                                <td class="sticky left-0 z-10 border border-gray-200 bg-inherit px-3 py-2 font-medium text-gray-900 dark:border-gray-700 dark:text-white">{{ $row->article_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->colour_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->article_no ?: '-' }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->po_number }}</td>
                                <td class="border border-gray-200 px-3 py-2 dark:border-gray-700">{{ $row->month_order_label }}</td>
                                @foreach ($this->sizes as $size)
                                    <td class="border border-gray-200 px-1 py-2 text-center tabular-nums dark:border-gray-700">{{ ($row->sizes[$size] ?? 0) ?: '-' }}</td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums dark:border-gray-700">{{ number_format($row->available_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="26" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada Repair Stock yang tersedia.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($this->stockRows->isNotEmpty())
                        <tfoot class="bg-sky-50 font-bold text-gray-900 dark:bg-gray-800 dark:text-white">
                            <tr>
                                <td colspan="5" class="border border-gray-200 px-3 py-3 text-right dark:border-gray-700">TOTAL AVAILABLE</td>
                                @foreach ($this->sizes as $size)
                                    <td class="border border-gray-200 px-1 py-3 text-center tabular-nums dark:border-gray-700">{{ number_format($this->stockRows->sum(fn ($r) => $r->sizes[$size] ?? 0)) }}</td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-3 text-center tabular-nums dark:border-gray-700">{{ number_format($this->stockRows->sum('available_total')) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Riwayat Pengajuan Re-Inspection</h3>
                <p class="mt-1 text-xs text-gray-500">10 pengajuan terakhir, termasuk pengajuan berstatus Draft.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-sm">
                    <thead style="display:table-header-group!important;visibility:visible!important;background:#0369a1!important;color:#fff!important">
                        <tr style="display:table-row!important;background:#0369a1!important;color:#fff!important">
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-left">NO. RE-INSPECTION</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-left">JENIS</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-left">TANGGAL</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-right">QTY</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-left">STATUS</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-left">CATATAN</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="px-3 py-2 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->recentRequests as $request)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $request->reinspection_no }}</td>
                                <td class="px-3 py-2">{{ str_replace(['bongkar', 'b_grade', 'inspect_100'], ['BONGKAR', 'B-GRADE', 'INSPECT 100%'], $request->repair_types ?: '-') }}</td>
                                <td class="px-3 py-2">{{ \Illuminate\Support\Carbon::parse($request->request_date)->format('d M Y') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($request->requested_qty) }}</td>
                                <td class="px-3 py-2"><span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">{{ strtoupper($request->status) }}</span></td>
                                <td class="px-3 py-2">{{ $request->notes ?: '-' }}</td>
                                <td class="px-3 py-2 text-center">
                                    <a href="{{ \App\Filament\Pages\ReinspectionResult::getUrl(['record' => $request->id]) }}"
                                       style="display:inline-block;background:#0369a1;color:#fff;padding:6px 10px;border-radius:6px;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap;">
                                        {{ strtolower($request->status) === 'draft' ? 'INPUT HASIL' : 'LIHAT HASIL' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-8 text-center text-gray-500">Belum ada pengajuan Re-Inspection.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
