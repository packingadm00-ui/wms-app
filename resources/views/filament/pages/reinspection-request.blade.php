<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $this->header->article_name ?: '-' }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $this->header->colour_name }} · {{ $this->header->article_no }} · {{ $this->header->po_number }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ strtoupper(substr($this->header->order_month, 0, 3)) }} {{ $this->header->order_year }}
                    </p>
                </div>
                <button type="button" wire:click="backToRepairStock" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-600 dark:text-gray-200">Kembali ke Repair Stock</button>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Matrix Pengajuan Re-Inspection</h3>
                <p class="mt-1 text-xs text-gray-500">Isi Qty Ajukan pada baris terakhir. Semua ukuran ditampilkan dalam format matrix seperti halaman Stock lainnya.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead style="display:table-header-group!important;visibility:visible!important;background:#0369a1!important;color:#fff!important">
                        <tr style="display:table-row!important;background:#0369a1!important;color:#fff!important">
                            <th style="display:table-cell!important;background:#0369a1!important;color:#fff!important" class="sticky left-0 z-20 min-w-[145px] border border-sky-700 px-3 py-2 text-left">KETERANGAN</th>
                            @foreach (range(28,47) as $size)
                                <th style="display:table-cell!important;background:#0369a1!important;color:#fff!important" class="w-12 min-w-[48px] border border-sky-700 px-1 py-2 text-center">{{ $size }}</th>
                            @endforeach
                            <th style="display:table-cell!important;background:#0369a1!important;color:#fff!important" class="w-20 min-w-[70px] border border-sky-700 px-2 py-2 text-center">TTL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([
                            'REPAIR STOCK' => 'repair',
                            'PENDING' => 'pending',
                            'AVAILABLE' => 'available',
                        ] as $label => $field)
                            <tr>
                                <td class="sticky left-0 z-10 border border-gray-200 bg-gray-50 px-3 py-3 font-semibold dark:border-gray-700 dark:bg-gray-800">{{ $label }}</td>
                                @foreach (range(28,47) as $size)
                                    <td class="border border-gray-200 px-1 py-3 text-center tabular-nums dark:border-gray-700">{{ number_format($this->sizeSummary[$size][$field]) ?: '-' }}</td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-3 text-center font-bold tabular-nums dark:border-gray-700">
                                    {{ number_format(collect($this->sizeSummary)->sum($field)) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-sky-50 dark:bg-sky-950/20">
                            <td class="sticky left-0 z-10 border border-gray-200 bg-sky-50 px-3 py-3 font-bold dark:border-gray-700 dark:bg-sky-950/30">QTY AJUKAN</td>
                            @foreach (range(28,47) as $size)
                                <td class="border border-gray-200 px-1 py-2 text-center dark:border-gray-700">
                                    <input type="number" min="0" max="{{ $this->sizeSummary[$size]['available'] }}" step="1"
                                        wire:model.live="requestQty.{{ $size }}"
                                        class="w-12 rounded-md border-gray-300 px-1 py-1 text-center text-xs tabular-nums shadow-sm dark:border-gray-600 dark:bg-gray-800"
                                        @disabled($this->sizeSummary[$size]['available'] <= 0)>
                                </td>
                            @endforeach
                            <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums dark:border-gray-700">{{ number_format($this->totalRequested) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Catatan Pengajuan (Opsional)</label>
            <textarea wire:model="requestNotes" rows="2" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
            <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-gray-500">Qty tidak boleh melebihi Available pada masing-masing size.</p>
                <div class="flex gap-2">
                    <button type="button" wire:click="backToRepairStock" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-600 dark:text-gray-200">Batal</button>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled" class="rounded-lg bg-primary-600 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-500 disabled:opacity-50">Submit Re-Inspection</button>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
