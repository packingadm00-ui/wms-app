<x-filament-panels::page>
    @php
        $note = $this->note;
        $groups = $note->details->groupBy(fn ($line) => implode('|', [
            $line->deliveryDetail->purchaseOrderDetail->purchaseOrder->po_number,
            $line->deliveryDetail->item->article->article_no,
            $line->deliveryDetail->item->articleColour->colour_name,
        ]));
        $sizeCode = strtoupper($note->size_code ?? 'A');

        $sizes = $sizeCode === 'B'
            ? range(36, 46)
            : range(28, 38);
        $grandPairs = (int) $note->details->sum('quantity');
        $grandCartons = (int) ceil($grandPairs / 12);
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div>
                <h2 class="text-xl font-bold">{{ $note->note_number }}</h2>
                <p class="text-sm text-gray-500">Delivery Note · {{ $note->note_date->format('d M Y') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span @class([
                    'rounded-full px-3 py-1 text-xs font-semibold',
                    'bg-gray-100 text-gray-700' => $note->status === 'Draft',
                    'bg-green-100 text-green-700' => $note->status === 'Posted',
                    'bg-red-100 text-red-700' => $note->status === 'Void',
                ])>{{ $note->status }}</span>

                @if(in_array($note->status, ['Draft', 'Posted'], true))
                    <button
                        type="button"
                        wire:click="startEdit"
                        class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                        Edit Surat Jalan
                    </button>
                @endif

                @if(in_array($note->status, ['Draft', 'Posted'], true))
                    <button
                        type="button"
                        wire:click="delete"
                        wire:confirm="Yakin ingin menghapus Surat Jalan {{ $note->note_number }}? Detail dan alokasinya juga akan dihapus."
                        class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                        Delete Delivery Note
                    </button>
                @endif

                <button
                    type="button"
                    onclick="window.print()"
                    class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"
                >
                    Print Document
                </button>
            </div>
        </div>

        {{-- PRINT FORMAT --}}
        <div class="sj-print-sheet rounded-lg border bg-white p-5 text-black shadow-sm">
            <style>
                .sj-print-sheet { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }
                .sj-print-sheet table { width: 100%; border-collapse: separate; }
                .sj-print-sheet th, .sj-print-sheet td { padding: 4px 5px; vertical-align: middle; }
                .sj-print-sheet .sj-items th, .sj-print-sheet .sj-items td { border: 1px solid #000000; }
                .sj-print-sheet .sj-items th { font-weight: 700; text-align: center; }
                .sj-print-sheet .num { text-align: right; white-space: nowrap; }
                .sj-print-sheet .center { text-align: center; }
                .sj-print-sheet .header-grid {
                    width: 100%;
                    table-layout: fixed;
                    margin-bottom: 20px;
                }
                .sj-print-sheet .header-grid td { 
                    vertical-align: top;
                    padding: 0 5px;
                 }
                .sj-print-sheet .company-block, .sj-print-sheet .recipient-block {
                    line-height: 1.5;
                }
                .sj-print-sheet .vehicle-info {
                    margin-bottom: 12px;
                    line-height: 1.5;
                }
                .sj-print-sheet .doc-number,
                .sj-print-sheet .doc-date {
                    font-size: 12px;
                    font-weight: 500;
                    margin-bottom: 5px;
                    
                }
                .sj-print-sheet .company { font-weight: 700; font-size: 12px; }
                .sj-print-sheet .doc-title { font-size: 16px; font-weight: 700; margin-bottom: 2px; }
                .sj-print-sheet .grand td { font-weight: 700; }
                .sj-print-sheet .sign td {
                    width: 20%;
                    padding: 4px 2px;
                    text-align: center;
                    vertical-align: middle;
                    font-size: 12px;
                }

                .sj-print-sheet .sign .sign-name {
                    height: 75px;
                    vertical-align: bottom;
                    font-size: 12px;
                    white-space: nowrap;
                }
                .sj-print-sheet {
                    width: 100%;
                    table-layout: fixed;
                }
                
            @media print {
                @page {
                    size: A4 portrait;
                    margin: 8mm;
                }

                html,
                body {
                    background: #fff !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    width: 100% !important;
                }

                /* Sembunyikan seluruh tampilan aplikasi */
                body * {
                    visibility: hidden !important;
                }

                /* Tampilkan hanya dokumen Surat Jalan */
                .sj-print-sheet,
                .sj-print-sheet * {
                    visibility: visible !important;
                }

                .sj-print-sheet {
                    position: absolute !important;
                    left: 0 !important;
                    top: 0 !important;
                    width: 100% !important;
                    max-width: 194mm !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    border: none !important;
                    box-shadow: none !important;
                    background: #fff !important;
                    color: #000 !important;
                    font-size: 10px !important;
                }

                .sj-print-sheet table {
                    width: 100% !important;
                    border-collapse: collapse !important;
                    page-break-inside: auto;
                }

                .sj-print-sheet tr {
                    page-break-inside: avoid;
                }

                .sj-print-sheet th,
                .sj-print-sheet td {
                    color: #000 !important;
                }

                .print\:hidden,
                button,
                input,
                nav,
                aside {
                    display: none !important;
                }
            }

            </style>

            {{-- INFORMASI KENDARAAN --}}
            <div class="vehicle-info">
                <span>
                    No. Kendaraan:
                    <strong>{{ $note->vehicle?->plate_number ?? '—' }}</strong>
                </span>
            
                
                @if($note->vehicle?->vendor_name)
                    <span class="ml-5">
                        Ekspedisi:
                        <strong>{{ $note->vehicle->vendor_name }}</strong>
                    </span>
                @endif
            </div>

            {{-- HEADER SURAT JALAN --}}
            <table class="header-grid">
                <tr>
                    {{-- PENGIRIM --}}
                    <td style="width:40%">
                        <div class="company-block">
                            <div class="company">PT. UNIMITRA KHARISMA</div>
                            <div>Jl. Raya Cileungsi KM. 17</div>
                            <div>Limusnunggal Cileungsi Bogor</div>
                            <div>Jawa Barat 16820</div>
                        </div>
                    </td>

                    {{-- DELIVERY NOTE --}}
                    <td style="width:45%">
                        <div class="doc-title">Delivery Note</div>
                        <div class="doc-number">
                            NO: {{ $note->note_number }}
                        </div>
                        <div class="doc-date">
                            DATE: {{ $note->note_date->format('d-m-Y') }}
                        </div>
                    </td>

                    {{-- PENERIMA --}}
                    <td style="width:25%">
                        <div class="recipient-block">
                            <div>Kepada Yth:</div>
                            <strong>
                                PT.PANATRADE CARAKA
                            </strong>
                            <div>JL. Daan Mogot No.151 RT 004/005</div>
                            <div>
                                Duri Kepa, Kebon Jeruk
                            </div>
                            <div>Jakarta Barat</div>
                        </div>
                    </td>
                </tr>
            </table>

            <table class="sj-items">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:2%">No.</th>
                        <th rowspan="2" style="width:10%">ORDER NO.</th>
                        <th rowspan="2" style="width:10%">ARTICLE NAME</th>
                        <th rowspan="2" style="width:10%">ART NO.</th>
                        <th rowspan="2" style="width:10%">COLOUR</th>
                        <th rowspan="2" style="width:4%">Unit</th>
                        @foreach($sizes as $size)
                            <th rowspan="2">{{ $size }}</th>
                        @endforeach
                        <th rowspan="2" style="width:5%">TOTAL</th>
                        <th rowspan="2" style="width:5%">REMARK</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groups as $index => $group)
                        @php
                            $first = $group->first();
                            $bySize = $group->groupBy(fn ($line) => (int) $line->deliveryDetail->item->size);
                            $linePairs = (int) $group->sum('quantity');
                            $lineCartons = (int) ceil($linePairs / 12);
                            $purchaseOrder = $first->deliveryDetail->purchaseOrderDetail->purchaseOrder;
                            $poNumber = $purchaseOrder->po_number;
                            $poMonth = trim((string) $purchaseOrder->order_month . ' ' . (string) $purchaseOrder->order_year);
                            $article = $first->deliveryDetail->item->article;
                            $colour = $first->deliveryDetail->item->articleColour->colour_name;
                        @endphp
                        <tr>
                            <td rowspan="2" class="center">{{ $loop->iteration }}</td>
                            <td rowspan="2">{{ $poNumber }}</td>
                            <td rowspan="2">{{ $article->articleName->article_name ?? '' }}</td>
                            <td rowspan="2">{{ $article->article_no }}</td>
                            <td rowspan="2">{{ $colour }}</td>
                            <td class="center">Prs</td>
                            @foreach($sizes as $size)
                                @php $qty = (int) ($bySize->get($size)?->sum('quantity') ?? 0); @endphp
                                <td class="num">{{ $qty > 0 ? number_format($qty) : '' }}</td>
                            @endforeach
                            <td class="num">{{ number_format($linePairs) }}</td>
                            <td rowspan="2">{{ $poMonth }}</td>
                        </tr>
                        <tr>
                            <td class="center">Ctn</td>
                            @foreach($sizes as $size)
                                @php $qty = (int) ($bySize->get($size)?->sum('quantity') ?? 0); @endphp
                                <td class="center">{{ $qty > 0 && $qty % 12 === 0 ? number_format((int) ($qty / 12)) : ($qty > 0 ? '—' : '') }}</td>
                            @endforeach
                            <td class="num">{{ number_format($lineCartons) }}</td>
                        </tr>
                    @endforeach
                    <tr class="grand">
                        <td colspan="6">GRAND TOTAL:</td>
                        @foreach($sizes as $size)
                            @php $sizeTotal = (int) $note->details->filter(fn ($line) => (int) $line->deliveryDetail->item->size === (int) $size)->sum('quantity'); @endphp
                            <td class="num">{{ $sizeTotal > 0 ? number_format($sizeTotal) : '' }}</td>
                        @endforeach
                        <td class="num">{{ number_format($grandPairs) }}</td>
                        <td>Prs</td>
                    </tr>
                    <tr class="grand">
                        <td colspan="6"></td>
                        @foreach($sizes as $size)
                            @php $sizeTotal = (int) $note->details->filter(fn ($line) => (int) $line->deliveryDetail->item->size === (int) $size)->sum('quantity'); @endphp
                            <td class="center">{{ $sizeTotal > 0 && $sizeTotal % 12 === 0 ? number_format((int) ($sizeTotal / 12)) : ($sizeTotal > 0 ? '—' : '') }}</td>
                        @endforeach
                        <td class="num">{{ number_format($grandCartons) }}</td>
                        <td>Ct</td>
                    </tr>
                </tbody>
            </table>

            <table class="sign mt-8">
                <tr>
                    <td style="width:20%">EKSPEDISI,</td>
                    <td style="width:20%">DIBUAT OLEH,</td>
                    <td style="width:20%">DIKELUARKAN OLEH,</td>
                    <td style="width:20%">DITERIMA OLEH,</td>
                    <td style="width:20%">DISETUJUI OLEH,</td>
                </tr>
                <tr>
                    <td class="sign-name">
                        ( <strong> {{ $note->signature_expedition ?: '____________' }} </strong> )
                    </td>
                    <td class="sign-name">
                        ( <strong> {{ $note->signature_created_by ?: '____________' }} </strong> )
                    </td>
                    <td class="sign-name">
                        ( <strong> {{ $note->signature_released_by ?: '____________' }} </strong> )
                    </td>
                    <td class="sign-name">
                        ( <strong> {{ $note->signature_received_by ?: '____________' }} </strong> )
                    </td>
                    <td class="sign-name">
                        ( <strong> {{ $note->signature_approved_by ?: '____________' }} </strong> )
                    </td>
                </tr>
            </table>
        </div>


        {{-- FORM EDIT SURAT JALAN --}}
        @if($isEditing)
            <section class="rounded-xl border p-4 space-y-5 print:hidden dark:border-gray-700">

                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold">Edit Surat Jalan</h3>
                    <span class="text-sm text-gray-500">
                        Nomor SJ: {{ $note->note_number }}
                    </span>
                </div>

                {{-- HEADER --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                    <label class="text-sm font-medium">
                        Tanggal Surat Jalan
                        <input
                            type="date"
                            wire:model="editNoteDate"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                        @error('editNoteDate')
                            <span class="text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="text-sm font-medium">
                        Size Code
                        <select
                            wire:model.live="editSizeCode"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                            <option value="A">A (28–38)</option>
                            <option value="B">B (36–46)</option>
                        </select>
                    </label>

                    <label class="text-sm font-medium">
                        Kendaraan
                        <select
                            wire:model="editVehicleId"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                            <option value="">-- Pilih Kendaraan --</option>
                            @foreach($this->vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">
                                    {{ $vehicle->plate_number }}
                                    {{ $vehicle->vendor_name ? ' - '.$vehicle->vendor_name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="text-sm font-medium">
                        Batch Kendaraan
                        <input
                            type="text"
                            wire:model="editBatch"
                            maxlength="50"
                            placeholder="Contoh: 1, 2, Pagi, Trip A"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                    </label>

                    <label class="text-sm font-medium">
                        Nama Driver
                        <input
                            type="text"
                            wire:model="editDriverName"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                    </label>

                    <label class="text-sm font-medium md:col-span-2">
                        Catatan
                        <input
                            type="text"
                            wire:model="editNotes"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        >
                    </label>
                </div>

                {{-- TABEL ARTICLE DAN SIZE --}}
                <div>
                    <h4 class="mb-2 font-semibold">Detail Quantity</h4>

                    <p class="mb-3 text-xs text-gray-500">
                        Maksimum Qty dihitung setelah dikurangi alokasi
                        Surat Jalan lain yang belum Void.
                    </p>

                    <div class="overflow-x-auto rounded-lg border dark:border-gray-700">
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="border p-2">PO</th>
                                    <th class="border p-2">Article No</th>
                                    <th class="border p-2">Colour</th>

                                    @foreach($this->editSizes as $size)
                                        <th class="border p-2">{{ $size }}</th>
                                    @endforeach

                                    <th class="border p-2">Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($this->editGroups as $group)
                                    @php
                                        $first = $group->first();

                                        $po = $first->purchaseOrderDetail->purchaseOrder;
                                        $article = $first->item->article;
                                        $colour = $first->item->articleColour;

                                        $bySize = $group->keyBy(
                                            fn ($line) => (int) $line->item->size
                                        );
                                    @endphp

                                    <tr>
                                        <td class="border p-2 whitespace-nowrap">
                                            {{ $po->po_number }}
                                        </td>

                                        <td class="border p-2 whitespace-nowrap">
                                            {{ $article->article_no }}
                                        </td>

                                        <td class="border p-2 whitespace-nowrap">
                                            {{ $colour->colour_name }}
                                        </td>

                                        @php $rowTotal = 0; @endphp

                                        @foreach($this->editSizes as $size)
                                            @php
                                                $sourceLine = $bySize->get($size);

                                                $maxQty = $sourceLine
                                                    ? max(
                                                        0,
                                                        (int) $sourceLine->quantity
                                                        - (int) $sourceLine->other_allocated
                                                    )
                                                    : 0;

                                                $currentQty = $sourceLine
                                                    ? (int) ($editQuantities[$sourceLine->id] ?? 0)
                                                    : 0;

                                                $rowTotal += $currentQty;
                                            @endphp

                                            <td class="border p-1 text-center">
                                                @if($sourceLine)
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="{{ $maxQty }}"
                                                        wire:model="editQuantities.{{ $sourceLine->id }}"
                                                        class="w-16 rounded border-gray-300 p-1 text-center text-xs dark:border-gray-700 dark:bg-gray-900"
                                                    >

                                                    <div class="mt-1 text-[10px] text-gray-500">
                                                        Max: {{ $maxQty }}
                                                    </div>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="border p-2 text-right font-semibold">
                                            {{ number_format($rowTotal) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td
                                            colspan="{{ count($this->editSizes) + 4 }}"
                                            class="p-4 text-center text-gray-500"
                                        >
                                            Tidak ada Article untuk Size Code ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- LIMA PARAF --}}
                <div>
                    <h4 class="mb-3 font-semibold">Nama Paraf / Penanggung Jawab</h4>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">

                        <label class="text-sm font-medium">
                            Ekspedisi
                            <input wire:model="signatureExpedition"
                                class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        </label>

                        <label class="text-sm font-medium">
                            Dibuat Oleh
                            <input wire:model="signatureCreatedBy"
                                class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        </label>

                        <label class="text-sm font-medium">
                            Dikeluarkan Oleh
                            <input wire:model="signatureReleasedBy"
                                class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        </label>

                        <label class="text-sm font-medium">
                            Diterima Oleh
                            <input wire:model="signatureReceivedBy"
                                class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        </label>

                        <label class="text-sm font-medium">
                            Disetujui Oleh
                            <input wire:model="signatureApprovedBy"
                                class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        </label>

                    </div>
                </div>

                {{-- ACTION --}}
                <div class="flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        wire:click="cancelEdit"
                        class="rounded-lg border px-4 py-2 text-sm"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        wire:click="saveEdit"
                        wire:confirm="Simpan perubahan Surat Jalan?"
                        class="rounded-lg bg-primary-600 px-5 py-2 text-sm font-semibold text-gray"
                    >
                        Simpan Perubahan
                    </button>
                </div>

            </section>
        @endif


        @if($note->status === 'Draft')
            <section class="rounded-xl border p-4 dark:border-gray-700 print:hidden">
                <h3 class="mb-3 font-semibold">Nama Paraf / Penanggung Jawab</h3>
                <p class="mb-3 text-xs text-gray-500">Isi nama sebelum dokumen dicetak</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <label class="text-sm font-medium">Ekspedisi
                        <input wire:model="signatureExpedition"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Nama ekspedisi">
                    </label>

                    <label class="text-sm font-medium">Dibuat Oleh
                        <input wire:model="signatureCreatedBy"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Nama pembuat">
                    </label>

                    <label class="text-sm font-medium">Dikeluarkan Oleh
                        <input wire:model="signatureReleasedBy"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Nama pengeluar">
                    </label>

                    <label class="text-sm font-medium">Diterima Oleh
                        <input wire:model="signatureReceivedBy"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Nama penerima">
                    </label>

                    <label class="text-sm font-medium">Disetujui Oleh
                        <input wire:model="signatureApprovedBy"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Nama penyetuju">
                    </label>
                </div>
                <div class="mt-3 flex justify-end">
                    <button wire:click="saveSignatures" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-gray">Simpan Nama Paraf</button>
                </div>
            </section>
            <div class="flex justify-end print:hidden">
                <button wire:click="issue" wire:confirm="Post Delivery Note ini?" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-gray">Post Delivery Note</button>
            </div>
        @endif

        @if($note->status !== 'Void')
            <div class="rounded-xl border p-4 dark:border-gray-700 print:hidden">
                <label class="block text-sm font-medium">Alasan Void
                    <input wire:model="voidReason" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                </label>
                <div class="mt-3 flex justify-end">
                    <button wire:click="void" wire:confirm="Void Delivery Note ini? Quantity akan tersedia kembali untuk Delivery Note lain." class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-600">Void Delivery Note</button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
