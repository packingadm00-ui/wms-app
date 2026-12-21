<x-filament-panels::page>
    @php
        $document = $this->document;
        $isDraft = $document && $document->status === 'Draft';
        $isCompleted = $document && $document->status === 'Completed';
        $isCancelled = $document && $document->status === 'Cancelled';
        $typeLabels = ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'];
    @endphp

    <div class="space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $document->reinspection_no }}</h2>
                    <p class="mt-1 text-xs text-gray-500">Tanggal Pengajuan: {{ \Illuminate\Support\Carbon::parse($document->request_date)->format('d/m/Y') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Catatan: {{ $document->notes ?: '-' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <span style="display:inline-block;padding:6px 11px;border-radius:20px;font-size:11px;font-weight:700;{{ $isDraft ? 'background:#fef3c7;color:#92400e;' : ($isCompleted ? 'background:#dcfce7;color:#166534;' : 'background:#fee2e2;color:#991b1b;') }}">
                        {{ strtoupper($document->status) }}
                    </span>
                    <button type="button" wire:click="backToRepairStock" style="border:1px solid #d1d5db;padding:8px 13px;border-radius:8px;font-size:12px;font-weight:600;">KEMBALI</button>
                </div>
            </div>
            <div class="mt-3 rounded-lg border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900">
                @if ($isDraft)
                    Isi quantity NON-PASS setelah pemeriksaan. PASS dihitung otomatis dari Qty Diajukan dikurangi NON-PASS. Isi NON-PASS untuk setiap ukuran yang diajukan (masukkan 0 jika tidak ada). PASS dihitung otomatis. Stok baru berpindah setelah tombol penyelesaian ditekan.
                @elseif ($isCompleted)
                    Dokumen sudah selesai pada {{ $document->completed_at ? $document->completed_at->format('d/m/Y H:i') : '-' }}. Hasil di bawah bersifat riwayat dan tidak dapat diubah.
                @else
                    Dokumen ini telah dibatalkan. Seluruh hasil ditampilkan sebagai riwayat dan tidak dapat diubah.
                @endif
            </div>
        </section>

        @forelse ($this->resultGroups as $group)
            <section wire:key="result-{{ $group->key }}" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-gray-900 dark:text-white">{{ $group->article_no ?: '-' }} — {{ $group->article_name ?: '-' }}</div>
                            <div class="mt-1 text-xs text-gray-500">PO: {{ $group->po_number }} | Colour: {{ $group->colour_name ?: '-' }} | Month Order: {{ $group->month_order }}</div>
                        </div>
                        <span style="display:inline-block;padding:5px 9px;border-radius:6px;background:#e0f2fe;color:#075985;font-size:11px;font-weight:700;">{{ $group->repair_type_label }}</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-max w-full border-collapse text-xs">
                        <thead style="display:table-header-group!important;visibility:visible!important;background:#0369a1!important;color:#fff!important">
                            <tr style="background:#0369a1!important;color:#fff!important">
                                <th style="background:#0369a1!important;color:#fff!important" class="border border-sky-700 px-3 py-2 text-left">KETERANGAN</th>
                                @foreach ($this->sizes as $size)
                                    <th style="background:#0369a1!important;color:#fff!important" class="min-w-[48px] border border-sky-700 px-1 py-2 text-center">{{ $size }}</th>
                                @endforeach
                                <th style="background:#0369a1!important;color:#fff!important" class="border border-sky-700 px-2 py-2 text-center">TTL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-gray-200 px-3 py-2 font-semibold dark:border-gray-700">QTY DIAJUKAN</td>
                                @foreach ($this->sizes as $size)
                                    <td class="border border-gray-200 px-1 py-2 text-center tabular-nums dark:border-gray-700">{{ $group->requested[$size] ?: '-' }}</td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums">{{ number_format(array_sum($group->requested)) }}</td>
                            </tr>
                            <tr class="bg-emerald-50 dark:bg-emerald-950/20">
                                <td class="border border-gray-200 px-3 py-2 font-semibold text-emerald-800 dark:border-gray-700 dark:text-emerald-300">PASS</td>
                                @foreach ($this->sizes as $size)
                                    @php $rawNonPass = $nonPassQty[$group->key][$size] ?? ''; $pass = ($rawNonPass === '' || $rawNonPass === null) ? null : max(0, (int) $group->requested[$size] - (int) $rawNonPass); @endphp
                                    <td class="border border-gray-200 px-1 py-2 text-center font-semibold tabular-nums text-emerald-800 dark:border-gray-700 dark:text-emerald-300">{{ is_null($pass) ? '-' : ($pass === 0 ? '0' : $pass) }}</td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums text-emerald-800 dark:text-emerald-300">{{ $this->allResultsEntered ? number_format(array_sum($group->requested) - array_sum(array_map('intval', (array) ($nonPassQty[$group->key] ?? [])))) : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="border border-gray-200 px-3 py-2 font-semibold text-rose-700 dark:border-gray-700 dark:text-rose-300">NON-PASS</td>
                                @foreach ($this->sizes as $size)
                                    <td class="border border-gray-200 px-1 py-2 text-center dark:border-gray-700">
                                        <input type="number" min="0" max="{{ $group->requested[$size] }}" step="1"
                                            wire:model.live="nonPassQty.{{ $group->key }}.{{ $size }}"
                                            @disabled(! $isDraft || $group->requested[$size] <= 0)
                                            class="w-12 rounded-md border-gray-300 px-1 py-1 text-center text-xs tabular-nums shadow-sm disabled:bg-gray-100 dark:border-gray-600 dark:bg-gray-800">
                                    </td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums">{{ number_format(array_sum(array_map('intval', (array) ($nonPassQty[$group->key] ?? [])))) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">Detail pengajuan tidak ditemukan.</div>
        @endforelse

        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs text-gray-500">Total Qty Diajukan</div>
                    <div class="text-lg font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($this->totalRequested) }}</div>
                    <div class="mt-1 text-xs text-gray-500">Total NON-PASS: {{ number_format($this->totalNonPass) }} | Total PASS: {{ $this->allResultsEntered ? number_format($this->totalRequested - $this->totalNonPass) : '-' }}</div>
                </div>
                @if ($isDraft)
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        wire:click="cancel"
                        wire:confirm="Yakin ingin membatalkan pengajuan Re-Inspection ini? Reservasi quantity akan dilepaskan."
                        wire:loading.attr="disabled"
                        style="background:#dc2626;color:#fff;padding:11px 18px;border-radius:8px;font-size:12px;font-weight:700;">
                        CANCEL RE-INSPECTION
                    </button>

                    <button
                        type="button"
                        wire:click="complete"
                        wire:loading.attr="disabled"
                        @disabled(! $this->allResultsEntered)
                        style="background:#047857;color:#fff;padding:11px 18px;border-radius:8px;font-size:12px;font-weight:700;">
                        SIMPAN HASIL & SELESAIKAN RE-INSPECTION
                    </button>
                </div>
                @elseif ($isCompleted)
                    <div class="flex flex-wrap items-center gap-2">
                        <span style="color:#166534;font-size:12px;font-weight:700;">
                            DOKUMEN SELESAI
                        </span>

                        <button
                            type="button"
                            wire:click="cancel"
                            wire:confirm="Yakin ingin membatalkan Re-Inspection Completed? PASS akan dikembalikan ke Repair Stock jika belum ada transaksi pengeluaran Release Inspection."
                            wire:loading.attr="disabled"
                            style="background:#dc2626;color:#fff;padding:11px 18px;border-radius:8px;font-size:12px;font-weight:700;">
                            CANCEL RE-INSPECTION
                        </button>
                    </div>
                @else
                    <span style="color:#991b1b;font-size:12px;font-weight:700;">
                        DOKUMEN DIBATALKAN
                    </span>
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>
