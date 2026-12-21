<x-filament-panels::page>
    @php
        $document = $this->document;
        $groupedDetails = $document->details->groupBy(fn ($d) => implode('|', [
            $d->purchaseOrderDetail?->purchase_order_id,
            $d->item?->article_id,
            $d->item?->article_colour_id,
        ]));
        $poCount = $document->details->map(fn ($d) => $d->purchaseOrderDetail?->purchase_order_id)->filter()->unique()->count();
        $totalQty = (int) $document->details->sum('quantity');
        $totalHpp = (float) $document->details->sum(fn ($d) => (float) $d->quantity * (float) $d->hpp);
        $totalInc = (float) $document->details->sum(fn ($d) => (float) $d->quantity * (float) $d->inc_ppn);
    @endphp
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div><a href="{{ \App\Filament\Pages\DeliveryList::getUrl() }}" class="text-xs font-semibold text-primary-600">← Delivery List</a><h2 class="mt-1 text-2xl font-bold text-gray-950 dark:text-gray">{{ $document->delivery_number }}</h2><p class="mt-1 text-sm text-gray-500">Delivery document detail and transaction audit.</p></div>
            <span @class(['inline-flex w-fit rounded-full px-3 py-1.5 text-sm font-semibold', 'bg-amber-100 text-amber-800' => $document->status === 'Draft', 'bg-emerald-100 text-emerald-800' => $document->status === 'Posted', 'bg-gray-100 text-gray-700' => $document->status === 'Reversed'])>{{ $document->status }}</span>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 xl:col-span-2">
                <h3 class="mb-4 font-semibold text-gray-900 dark:text-gray">Delivery Header</h3>
                <div class="grid grid-cols-2 gap-x-5 gap-y-4 text-sm md:grid-cols-3">
                    <div><div class="text-xs text-gray-500">Delivery Date</div><div class="mt-1 font-medium">{{ $document->delivery_date?->format('d M Y') }}</div></div>
                    <div><div class="text-xs text-gray-500">Customer</div><div class="mt-1 font-medium">{{ $document->customer?->customer_name ?? '-' }}</div></div>
                    <div><div class="text-xs text-gray-500">PO Count</div><div class="mt-1 font-medium">{{ $poCount }}</div></div>
                    <div class="col-span-2 md:col-span-3"><div class="text-xs text-gray-500">Ship To</div><div class="mt-1 font-medium">{{ $document->customerAddress?->recipient_name ?: $document->customerAddress?->address_name ?: '-' }}</div><div class="text-xs text-gray-500">{{ trim(($document->customerAddress?->address ?? '') . ' ' . ($document->customerAddress?->city ?? '')) }}</div></div>
                    <div><div class="text-xs text-gray-500">Vehicle</div><div class="mt-1 font-medium">{{ $document->vehicle?->plate_number ?? '-' }}</div></div>
                    <div><div class="text-xs text-gray-500">Driver</div><div class="mt-1 font-medium">{{ $document->driver_name ?: '-' }}</div></div>
                    <div><div class="text-xs text-gray-500">Created By</div><div class="mt-1 font-medium">{{ $document->createdBy?->name ?? '-' }}</div></div>
                    @if($document->notes)<div class="col-span-2 md:col-span-3"><div class="text-xs text-gray-500">Notes</div><div class="mt-1">{{ $document->notes }}</div></div>@endif
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <h3 class="mb-4 font-semibold text-gray-900 dark:text-gray">Delivery Summary</h3>
                <div class="space-y-3 text-sm"><div class="flex justify-between"><span class="text-gray-500">Total PO</span><strong>{{ $poCount }}</strong></div><div class="flex justify-between"><span class="text-gray-500">Detail Size</span><strong>{{ $document->details->count() }}</strong></div><div class="flex justify-between"><span class="text-gray-500">Total Quantity</span><strong>{{ number_format($totalQty) }} pairs</strong></div><div class="border-t border-gray-200 pt-3 dark:border-gray-700"><div class="flex justify-between"><span class="text-gray-500">Total HPP</span><strong>Rp {{ number_format($totalHpp,0,',','.') }}</strong></div><div class="mt-2 flex justify-between"><span class="text-gray-500">Total PPN</span><strong>Rp {{ number_format($totalInc-$totalHpp,0,',','.') }}</strong></div><div class="mt-3 flex justify-between text-base"><span class="font-semibold">Total INC PPN</span><strong class="text-primary-700 dark:text-primary-300">Rp {{ number_format($totalInc,0,',','.') }}</strong></div></div></div>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="font-semibold text-gray-900 dark:text-gray">Delivery Items</h3>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <table class="w-full min-w-[1460px] table-fixed text-center text-xs">
                    <colgroup>
                        <col style="width: 150px">
                        <col style="width: 130px">
                        <col style="width: 220px">
                        @foreach(range(28, 47) as $size)
                            <col style="width: 48px">
                        @endforeach
                    </colgroup>
                    <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th class="sticky left-0 z-20 min-w-[150px] bg-gray-50 px-3 py-3 text-left dark:bg-gray-800">PO Number</th>
                            <th class="min-w-[130px] px-3 py-3 text-left">Article</th>
                            <th class="min-w-[220px] px-3 py-3 text-left">Description</th>
                            @foreach(range(28, 47) as $size)
                                <th class="px-1 py-3">{{ $size }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($groupedDetails as $rows)
                            @php
                                $first = $rows->first();
                                $bySize = $rows->keyBy(fn ($d) => (int) $d->item?->size);
                            @endphp
                            <tr>
                                <td class="sticky left-0 z-10 bg-white px-3 py-3 text-left font-semibold text-gray-900 dark:bg-gray-900 dark:text-gray-100">{{ $first->purchaseOrderDetail?->purchaseOrder?->po_number ?? '-' }}</td>
                                <td class="px-3 py-3 text-left font-medium text-gray-800 dark:text-gray-200">{{ $first->item?->article?->article_no ?? '-' }}</td>
                                <td class="px-3 py-3 text-left text-gray-600 dark:text-gray-300">{{ $first->item?->article?->articleName?->article_name }} · {{ $first->item?->articleColour?->colour_name }}</td>
                                @foreach(range(28, 47) as $size)
                                    @php $d = $bySize->get($size); @endphp
                                    <td class="overflow-hidden px-1 py-3 tabular-nums">
                                        @if(!$d)
                                            —
                                        @elseif($document->status === 'Draft')
                                            <input type="number" min="0" max="{{ $this->draftAvailable[$d->id] ?? $d->quantity }}" wire:model.live="draftQuantities.{{ $d->id }}" aria-label="Edit quantity size {{ $size }}" class="w-full max-w-[40px] rounded-md border-gray-300 px-0.5 py-1 text-center text-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
                                        @else
                                            <strong>{{ number_format($d->quantity) }}</strong>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="23" class="px-4 py-10 text-center text-sm text-gray-500">No delivery detail.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">Source PO detail is preserved for each size. Ledger source links are recorded when Posted.</p>
        </div>

        @if($document->status === 'Draft')
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30 sm:flex-row sm:items-center sm:justify-between"><span class="text-xs text-amber-800 dark:text-amber-200">Edit quantity langsung pada kolom size, lalu klik Save Changes. Penghapusan dokumen dilakukan dari Delivery List.</span><div class="flex gap-2"><button wire:click="saveDraftChanges" class="rounded-lg border border-amber-300 px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-800 dark:text-amber-100">Save Changes</button><button wire:click="postDelivery" wire:confirm="Post dokumen ini? Stok Release Inspection akan berkurang." class="rounded-lg border border-amber-300 px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-800 dark:text-amber-100">Post Delivery</button></div></div>
        @elseif($document->status === 'Posted')
            <div class="flex flex-wrap gap-2">
                <a href="{{ \App\Filament\Pages\NewDeliveryNote::getUrl() . '?delivery=' . $document->id }}" class="rounded-lg border border-primary-300 px-4 py-2.5 text-sm font-semibold text-primary-700 dark:border-primary-700 dark:text-primary-300">Create Delivery Note</a>
                <a href="{{ \App\Filament\Pages\NewInvoice::getUrl() . '?delivery=' . $document->id }}" class="rounded-lg border border-primary-300 px-4 py-2.5 text-sm font-semibold text-primary-700 dark:border-primary-700 dark:text-primary-300">Create Invoice</a>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"><h3 class="font-semibold text-gray-900 dark:text-gray">Reverse Delivery</h3><p class="mt-1 text-xs text-gray-500">Reversal akan menambah kembali saldo Release Inspection melalui ledger baru. Transaksi Posted tidak dihapus.</p><textarea wire:model="reversalReason" rows="2" placeholder="Reason for reversal..." class="mt-3 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray"></textarea>@error('reason')<p class="mt-1 text-xs text-danger-600">{{ $message }}</p>@enderror<div class="mt-3 flex justify-end"><button wire:click="reverseDelivery" wire:confirm="Yakin melakukan reversal Delivery ini?" class="rounded-lg border border-danger-300 px-4 py-2 text-sm font-semibold text-danger-700 hover:bg-danger-50 dark:border-danger-800 dark:text-danger-300">Reverse Delivery</button></div></div>
        @elseif($document->status === 'Reversed')
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm dark:border-gray-700 dark:bg-gray-800"><strong>Reversal Reason:</strong> {{ $document->reversal_reason }}<div class="mt-1 text-xs text-gray-500">Reversed by {{ $document->reversedBy?->name ?? '-' }} · {{ $document->reversed_at?->format('d M Y H:i') }}</div></div>
        @endif
    </div>
</x-filament-panels::page>
