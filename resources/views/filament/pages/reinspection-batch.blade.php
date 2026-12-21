<x-filament-panels::page>
    <div class="space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Form Pengajuan Re-Inspection</h2>
                    <p class="mt-1 text-xs text-gray-500">Pilih jenis repair, tambahkan Article No yang diperlukan, lalu isi quantity per ukuran.</p>
                </div>
                <button type="button" wire:click="backToRepairStock"
                    style="border:1px solid #d1d5db;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:600;">
                    KEMBALI
                </button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs font-semibold uppercase text-gray-500">No. Re-Inspection</div>
                    <div class="mt-1 text-sm font-bold text-gray-900 dark:text-white">Otomatis saat Draft disimpan</div>
                    <div class="mt-1 text-xs text-gray-500">Nomor dokumen unik akan muncul di riwayat setelah disimpan.</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs font-semibold uppercase text-gray-500">Tanggal Pengajuan</div>
                    <div class="mt-1 text-sm font-bold text-gray-900 dark:text-white">{{ now()->format('d/m/Y') }}</div>
                    <div class="mt-1 text-xs text-gray-500">Tanggal otomatis saat Draft dibuat.</div>
                </div>
            </div>

            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                Status dokumen saat disimpan adalah DRAFT. Hasil PASS/Non-PASS belum diisi dan belum ada penambahan ke Release Inspection.
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap gap-2">
                @foreach ([
                    'bongkar' => 'BONGKAR',
                    'b_grade' => 'B-GRADE',
                    'inspect_100' => 'INSPECT 100%',
                ] as $type => $label)
                    <button type="button" wire:click="switchType('{{ $type }}')"
                        style="padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;{{ $activeType === $type ? 'background:#0369a1;color:#fff;border:1px solid #0369a1;' : 'background:#fff;color:#374151;border:1px solid #d1d5db;' }}">
                        {{ $label }}
                        <span style="margin-left:5px;opacity:.8">({{ count($selectedGroups[$type] ?? []) }})</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-4">
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-200">Pilih Article No untuk {{ ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'][$activeType] }}</label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <select
                        wire:key="article-select-{{ $activeType }}"
                        wire:model.live="selectedArticleKey"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">-- Pilih Article No / PO / Colour --</option>
                        @foreach ($this->articleOptions as $key => $label)
                            <option wire:key="article-option-{{ $activeType }}-{{ $key }}" value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="addSelectedArticle"
                        style="display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;background:#0369a1;color:#fff;padding:10px 18px;border-radius:8px;font-size:12px;font-weight:700;">
                        + TAMBAH ARTIKEL
                    </button>
                </div>
                <p class="mt-2 text-xs text-gray-500">Daftar pilihan hanya menampilkan stok Available untuk jenis repair pada tab aktif. Satu tab dapat berisi satu atau banyak Article No.</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Daftar Artikel — {{ ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'][$activeType] }}</h3>
                <p class="mt-1 text-xs text-gray-500">Identitas setiap artikel ditampilkan di kolom tabel. Isi hanya quantity yang ingin diajukan per ukuran.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead style="display:table-header-group!important;visibility:visible!important;background:#0369a1!important;color:#fff!important">
                        <tr style="background:#0369a1!important;color:#fff!important">
                            @foreach (['NO PO', 'ARTICLE', 'ART NO', 'COLOUR', 'MONTH ORDER', 'KETERANGAN'] as $heading)
                                <th style="background:#0369a1!important;color:#fff!important" class="border border-sky-700 px-2 py-2 text-left">{{ $heading }}</th>
                            @endforeach
                            @foreach ($this->sizes as $size)
                                <th style="background:#0369a1!important;color:#fff!important" class="min-w-[48px] border border-sky-700 px-1 py-2 text-center">{{ $size }}</th>
                            @endforeach
                            <th style="background:#0369a1!important;color:#fff!important" class="border border-sky-700 px-2 py-2 text-center">TTL</th>
                            <th style="background:#0369a1!important;color:#fff!important" class="border border-sky-700 px-2 py-2 text-center">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->activeSelectedGroups as $group)
                            <tr wire:key="request-{{ $activeType }}-{{ $group->key }}">
                                <td class="border border-gray-200 px-2 py-2 align-middle dark:border-gray-700">{{ $group->po_number }}</td>
                                <td class="border border-gray-200 px-2 py-2 align-middle dark:border-gray-700">{{ $group->article_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-2 py-2 align-middle font-semibold dark:border-gray-700">{{ $group->article_no ?: '-' }}</td>
                                <td class="border border-gray-200 px-2 py-2 align-middle dark:border-gray-700">{{ $group->colour_name ?: '-' }}</td>
                                <td class="border border-gray-200 px-2 py-2 align-middle dark:border-gray-700">{{ $group->month_order }}</td>
                                <td class="border border-gray-200 px-2 py-2 font-semibold dark:border-gray-700">QTY AJUKAN</td>
                                @foreach ($this->sizes as $size)
                                    <td class="border border-gray-200 px-1 py-2 text-center dark:border-gray-700">
                                        <input type="number" min="0" max="{{ $group->sizes[$size] }}" step="1"
                                            wire:model.live="requestQty.{{ $group->key }}.{{ $size }}"
                                            @disabled($group->sizes[$size] <= 0)
                                            class="w-12 rounded-md border-gray-300 px-1 py-1 text-center text-xs tabular-nums shadow-sm disabled:bg-gray-100 dark:border-gray-600 dark:bg-gray-800">
                                    </td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-2 text-center font-bold tabular-nums">{{ number_format(array_sum(array_map(fn ($value) => (int) $value, (array) ($this->requestQty[$group->key] ?? [])))) }}</td>
                                <td class="border border-gray-200 px-2 py-2 text-center align-middle dark:border-gray-700">
                                    <button type="button" wire:click="removeSelectedArticle('{{ $activeType }}', '{{ $group->key }}')"
                                        style="border:1px solid #dc2626;color:#dc2626;padding:7px 9px;border-radius:7px;font-size:10px;font-weight:700;white-space:nowrap;">
                                        HAPUS
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="28" class="px-4 py-10 text-center text-sm text-gray-500">
                                    Belum ada artikel pada tab {{ ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'][$activeType] }}. Pilih Article No di atas, lalu klik TAMBAH ARTIKEL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3 text-xs text-gray-500 dark:border-gray-700">Setiap artikel hanya menampilkan baris QTY AJUKAN. Quantity tidak boleh melebihi Available per ukuran; batas maksimum tetap divalidasi oleh sistem.</div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Catatan Pengajuan (Opsional)</label>
            <textarea wire:model="requestNotes" rows="2" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs text-gray-500">Total Qty Pengajuan (semua tab)</div>
                    <div class="text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($this->totalRequested) }}</div>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="backToRepairStock" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-600 dark:text-gray-200">BATAL</button>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled" @disabled($this->totalRequested <= 0)
                        style="background:#0369a1;color:#fff;padding:10px 18px;border-radius:8px;font-size:12px;font-weight:700;opacity:{{ $this->totalRequested <= 0 ? '0.5' : '1' }}">
                        SIMPAN DRAFT PENGAJUAN
                    </button>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
