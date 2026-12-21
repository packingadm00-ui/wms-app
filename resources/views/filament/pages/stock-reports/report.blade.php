<x-filament-panels::page>
    <div class="space-y-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-lg font-semibold">{{ $this->reportTitle }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $this->reportDescription }}</p>
        </div>

        @if ($this->isLocationReport)
            <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-800 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-200">
                <strong>Data lokasi belum tersedia pada saldo stok.</strong>
                <p class="mt-1">Saat ini lokasi hanya tercatat pada Production Receipt. Stock Ledger dan Stock Snapshot belum menyimpan location_id, sehingga laporan lokasi tidak akan menebak lokasi stok berdasarkan lokasi penerimaan.</p>
                <p class="mt-1">Agar laporan ini akurat, perlu pengembangan alur perpindahan stok dan pencatatan location_id pada ledger serta snapshot.</p>
            </div>
        @else
            <div class="flex flex-wrap items-end justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                @if ($this->isDateFilteredReport)
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="text-sm">Dari tanggal<input type="date" wire:model.live="fromDate" class="mt-1 block rounded-lg border-gray-300 text-sm dark:bg-gray-800 dark:border-gray-600"></label>
                        <label class="text-sm">Sampai tanggal<input type="date" wire:model.live="toDate" class="mt-1 block rounded-lg border-gray-300 text-sm dark:bg-gray-800 dark:border-gray-600"></label>
                    </div>
                @else
                    <span class="text-xs text-gray-500">Data saldo terkini / snapshot tersedia</span>
                @endif
                <x-filament::button wire:click="exportCsv" icon="heroicon-o-arrow-down-tray">Export CSV</x-filament::button>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                @php($rows = $this->rows)
                @if ($rows->isEmpty())
                    <div class="p-6 text-center text-sm text-gray-500">Belum ada data untuk ditampilkan. Untuk laporan snapshot, pastikan snapshot sudah dibuat.</div>
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left dark:bg-gray-800"><tr>
                            @foreach (array_keys((array) $rows->first()) as $heading)
                                <th class="whitespace-nowrap px-3 py-3 font-semibold">{{ str($heading)->replace('_',' ')->title() }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($rows as $row)
                                <tr>@foreach ((array) $row as $value)<td class="whitespace-nowrap px-3 py-2">{{ $value ?? '—' }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
            <p class="text-xs text-gray-500">Jumlah baris: {{ $rows->count() }}. Export CSV mengikuti data yang ditampilkan.</p>
        @endif
    </div>
</x-filament-panels::page>
