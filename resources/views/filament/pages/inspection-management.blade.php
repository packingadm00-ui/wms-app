<x-filament-panels::page>
    <style>
        .inspection-matrix-table {
            table-layout: fixed;
            width: 100%;
            min-width: 1326px;
        }
        .inspection-matrix-table th,
        .inspection-matrix-table td {
            box-sizing: border-box;
            overflow-wrap: anywhere;
            word-break: normal;
        }
        .inspection-matrix-table th {
            white-space: nowrap;
            padding-left: 4px;
            padding-right: 4px;
        }
        .inspection-matrix-table td {
            padding-left: 4px;
            padding-right: 4px;
        }
        .inspection-matrix-table input {
            max-width: 100%;
            box-sizing: border-box;
        }
        .inspection-matrix-table .inspection-identity-cell {
            white-space: normal;
            line-height: 1.35;
        }
    </style>
    <div class="space-y-6">
        @if (! $inspectionDocument)
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="mb-3">
                    <h2 class="text-base font-semibold">Posted Allocation Waiting / Has Inspection</h2>
                    <p class="text-sm text-gray-500">Choose one Allocation Document. One Allocation only has one Inspection Document.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-sm">
                        <thead class="bg-gray-50 text-left dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2">Allocation Number</th>
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2 text-right">Detail</th>
                                <th class="px-3 py-2">Inspection</th>
                                <th class="px-3 py-2 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($postedAllocations as $allocation)
                                <tr>
                                    <td class="px-3 py-3 font-medium">{{ $allocation->allocation_number }}</td>
                                    <td class="px-3 py-3">{{ $allocation->allocation_date?->format('d M Y') }}</td>
                                    <td class="px-3 py-3 text-right">{{ number_format($allocation->details_count) }}</td>
                                    <td class="px-3 py-3">
                                        @php $inspection = \App\Models\InspectionDocument::where('allocation_document_id', $allocation->id)->first(); @endphp
                                        @if ($inspection)
                                            <span class="rounded-full bg-success-50 px-2 py-1 text-xs font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ $inspection->status }}</span>
                                        @else
                                            <span class="text-gray-500">Not made yet</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        <x-filament::button size="sm" wire:click="openInspection({{ $allocation->id }})">{{ $inspection ? 'Open Inspection' : 'Start Inspection' }}</x-filament::button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-8 text-center text-gray-500">There are no Allocations with a Posted status yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">{{ $inspectionDocument->allocationDocument->allocation_number }}</h2>
                    <p class="text-sm text-gray-500">Inspection {{ $inspectionDocument->status }} · All POs and Articles in this Allocation</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($inspectionDocument->status !== 'Draft')
                        <x-filament::button color="danger" outlined wire:click="deleteDraftInspection" wire:confirm="Are you sure you want to delete the Draft for Allocation {{ $inspectionDocument->allocationDocument->allocation_number }}? All the inspection details will be deleted as well.">Delete Draft</x-filament::button>
                    @endif
                    <div class="flex flex-wrap gap-2">
                    @if ($inspectionDocument->status === 'Draft')
                        <x-filament::button
                            color="danger"
                            outlined
                            wire:click="deleteDraftInspection"
                            wire:confirm="Are you sure you want to delete the Inspection Draft for Allocation {{ $inspectionDocument->allocationDocument->allocation_number }}? All the inspection details will be deleted as well."
                        >
                            Delete Draft
                        </x-filament::button>
                    @endif

                    <x-filament::button
                        color="gray"
                        outlined
                        wire:click="backToList"
                    >
                        Back to the list
                    </x-filament::button>
                </div>
                </div>
            </div>

            @if ($inspectionDocument->status !== 'Cancelled')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <label class="block">
                        <span class="mb-1 block text-sm font-medium">Inspection Date</span>
                        <input type="date" wire:model="inspectionDate"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    </label>

                    <label class="block md:col-span-2">
                        <span class="mb-1 block text-sm font-medium">Notes</span>
                        <input type="text" wire:model="notes"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Inspection Notes">
                    </label>
                </div>
            @else
                <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-700 dark:border-danger-500/30 dark:bg-danger-500/10 dark:text-danger-400">
                    This inspection has been canceled. All results can only be viewed and cannot be changed.
                </div>
            @endif

            @php
                $allDetails = $inspectionDocument->allocationDocument->details;
                // Kolom ukuran selalu tetap 28 sampai 46 sesuai format Inspection yang diminta.
                $sizeValues = range(28, 46);
                $groups = $allDetails->groupBy(function ($detail) {
                    $poId = $detail->purchaseOrderDetail?->purchase_order_id ?? 'no-po';
                    $item = $detail->item;
                    return implode('|', [$poId, $item?->article_id ?? 'no-article', $item?->article_colour_id ?? 'no-colour']);
                });
            @endphp

            <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <h3 class="font-semibold">Inspection Result Matrix</h3>
                    <p class="text-xs text-gray-500">Format per PO + Article + Colour. Ukuran tetap 28–46; PASS dihitung otomatis dari Allocation dikurangi seluruh hasil Non-PASS.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="inspection-matrix-table w-full border-collapse text-xs">
                        <colgroup>
                            <col style="width: 120px;">
                            <col style="width: 125px;">
                            <col style="width: 100px;">
                            <col style="width: 145px;">
                            <col style="width: 100px;">
                            @foreach ($sizeValues as $size)
                                <col style="width: 36px;">
                            @endforeach
                            <col style="width: 52px;">
                        </colgroup>
                        <thead class="bg-orange-500 text-gray-950 dark:bg-orange-600">
                            <tr>
                                <th class="border border-gray-500 px-3 py-2 text-left">ITEM</th>
                                <th class="border border-gray-500 px-3 py-2 text-left">COLOR</th>
                                <th class="border border-gray-500 px-3 py-2 text-left">NO ARTICLE</th>
                                <th class="border border-gray-500 px-3 py-2 text-left">NO PO</th>
                                <th class="border border-gray-500 px-3 py-2 text-left">RESULT</th>
                                @foreach ($sizeValues as $size)
                                    <th class="border border-gray-500 px-1 py-2 text-center">{{ $size }}</th>
                                @endforeach
                                <th class="border border-gray-500 px-2 py-2 text-center">TTL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($groups as $group)
                                @php
                                    $first = $group->first();
                                    $bySize = $group->keyBy(fn ($detail) => (string) ($detail->item?->size ?? ''));
                                    $itemName = $first->item?->article?->articleName?->article_name ?? '-';
                                    $colourName = $first->item?->articleColour?->colour_name ?? '-';
                                    $articleNo = $first->item?->article?->article_no ?? '-';
                                    $poNumber = $first->purchaseOrderDetail?->purchaseOrder?->po_number ?? '-';
                                @endphp

                                @foreach (['ALLOC', 'PASS', 'BONGKAR', 'B-GRADE', 'INSPECT 100%'] as $resultType)
                                    @php $rowTotal = 0; @endphp
                                    <tr class="{{ $resultType === 'ALLOC' ? 'bg-gray-50/70 dark:bg-gray-800/50' : '' }}">
                                        @if ($loop->first)
                                            <td rowspan="5" class="inspection-identity-cell border border-gray-400 px-2 py-2 align-middle font-medium">{{ $itemName }}</td>
                                            <td rowspan="5" class="inspection-identity-cell border border-gray-400 px-2 py-2 align-middle">{{ $colourName }}</td>
                                            <td rowspan="5" class="inspection-identity-cell border border-gray-400 px-2 py-2 align-middle font-semibold">{{ $articleNo }}</td>
                                            <td rowspan="5" class="inspection-identity-cell border border-gray-400 px-2 py-2 align-middle">{{ $poNumber }}</td>
                                        @endif
                                        <td class="border border-gray-400 px-2 py-2 font-medium">{{ $resultType }}</td>

                                        @foreach ($sizeValues as $size)
                                            @php
                                                $detail = $bySize->get((string) $size);
                                                $id = $detail?->id;
                                                $row = $id ? ($rows[$id] ?? []) : [];
                                                $bongkar = (int) ($row['bongkar_qty'] ?? 0);
                                                $bGrade = (int) ($row['b_grade_qty'] ?? 0);
                                                $inspect100 = (int) ($row['inspect_100_qty'] ?? 0);
                                                $allocationQty = (int) ($detail?->quantity ?? 0);
                                                $passQty = max(0, $allocationQty - $bongkar - $bGrade - $inspect100);
                                                $cellValue = match ($resultType) {
                                                    'ALLOC' => $detail ? $allocationQty : null,
                                                    'PASS' => $detail ? $passQty : null,
                                                    'BONGKAR' => $detail ? $bongkar : null,
                                                    'B-GRADE' => $detail ? $bGrade : null,
                                                    'INSPECT 100%' => $detail ? $inspect100 : null,
                                                    default => null,
                                                };
                                                $rowTotal += (int) ($cellValue ?? 0);
                                            @endphp
                                            <td class="border border-gray-400 px-1 py-1 text-center">
                                                @if ($detail && $resultType === 'BONGKAR')
                                                    <input type="number" min="0" step="1" 
                                                    wire:model.live.debounce.300ms="rows.{{ $id }}.bongkar_qty" 
                                                    @if ($inspectionDocument->status === 'Cancelled') disabled @endif
                                                    class="w-full min-w-0 border-0 bg-transparent p-1 text-center focus:ring-1 focus:ring-primary-500 dark:text-white">
                                                @elseif ($detail && $resultType === 'B-GRADE')
                                                    <input type="number" min="0" step="1" 
                                                    wire:model.live.debounce.300ms="rows.{{ $id }}.b_grade_qty" 
                                                    @if ($inspectionDocument->status === 'Cancelled') disabled @endif
                                                    class="w-full min-w-0 border-0 bg-transparent p-1 text-center focus:ring-1 focus:ring-primary-500 dark:text-white">
                                                @elseif ($detail && $resultType === 'INSPECT 100%')
                                                    <input type="number" min="0" step="1" 
                                                    wire:model.live.debounce.300ms="rows.{{ $id }}.inspect_100_qty" 
                                                    @if ($inspectionDocument->status === 'Cancelled') disabled @endif
                                                    class="w-full min-w-0 border-0 bg-transparent p-1 text-center focus:ring-1 focus:ring-primary-500 dark:text-white">
                                                @elseif ($detail)
                                                    <span class="{{ $resultType === 'PASS' ? 'font-bold text-success-600' : '' }}">{{ $cellValue ?: '-' }}</span>
                                                @else
                                                    <span class="text-gray-300">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="border border-gray-400 px-2 py-1 text-center font-semibold">{{ $rowTotal ?: '-' }}</td>
                                    </tr>
                                @endforeach
                                <tr class="bg-gray-50/70 dark:bg-gray-800/40">
                                    <td colspan="5" class="border border-gray-400 px-2 py-1 text-right font-medium text-gray-500">REMARK</td>
                                    @foreach ($sizeValues as $size)
                                        @php $detail = $bySize->get((string) $size); $id = $detail?->id; @endphp
                                        <td class="border border-gray-400 px-1 py-1">
                                            @if ($detail)
                                                <input type="text" 
                                                wire:model="rows.{{ $id }}.remark" 
                                                @if ($inspectionDocument->status === 'Cancelled') disabled @endif
                                                aria-label="Remark size {{ $size }}" 
                                                class="w-full min-w-0 border-0 bg-transparent p-1 text-center dark:text-white">
                                            @else
                                                <span class="text-gray-300">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="border border-gray-400 px-1 py-1"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">

    <div>
        @if ($inspectionDocument->status === 'Cancelled')
            <span class="text-sm font-semibold text-danger-600 dark:text-danger-400">
                INSPECTION CANCELLED
            </span>
        @endif
    </div>

    <div class="flex flex-wrap justify-end gap-2">

        @if ($inspectionDocument->status === 'Draft')
            <x-filament::button
                color="gray"
                outlined
                wire:click="saveInspection">
                Simpan
            </x-filament::button>

            <x-filament::button
                color="success"
                wire:click="completeInspection"
                wire:confirm="Selesaikan Inspection untuk seluruh Allocation Document ini?">
                Selesaikan Inspection
            </x-filament::button>
        @endif

        @if ($inspectionDocument->status === 'Completed')
            <x-filament::button
                color="gray"
                outlined
                wire:click="saveInspection">
                Simpan Perubahan
            </x-filament::button>

            <x-filament::button
                color="danger"
                wire:click="cancelInspection"
                wire:confirm="PERINGATAN: Batalkan Inspection ini? Sistem akan membuat transaksi reversal pada Stock Ledger. Proses ini tidak dapat dibatalkan kembali.">
                Cancel Inspection
            </x-filament::button>
        @endif

    </div>
</div>
        @endif
    </div>
</x-filament-panels::page>
