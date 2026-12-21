    @php
    $sizes = range(28, 47);
    $activePoId = (int) ($activePurchaseOrderId ?? $purchaseOrders->first()?->id ?? 0);
@endphp

<div class="space-y-4">
    @if (! $selectedArticleId)
        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
            <p class="font-medium text-gray-700 dark:text-gray-200">No article selected</p>
            <p class="mt-1 text-sm text-gray-500">
                Select an article from the Articles tab to display its purchase orders.
            </p>
        </div>
    @elseif ($purchaseOrders->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
            <p class="font-medium text-gray-700 dark:text-gray-200">No purchase orders found</p>
            <p class="mt-1 text-sm text-gray-500">
                No PO contains an item belonging to the selected article.
            </p>
        </div>
    @else
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-3 dark:border-gray-700">
                @foreach ($purchaseOrders as $purchaseOrder)
                    <button
                        type="button"
                        wire:click="selectPurchaseOrder({{ (int) $purchaseOrder->id }})"
                        @class([
                            'rounded-lg px-3 py-2 text-sm font-medium',
                            'bg-primary-600 text-white' => $activePoId === (int) $purchaseOrder->id,
                            'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' => $activePoId !== (int) $purchaseOrder->id,
                        ])
                    >
                        {{ $purchaseOrder->po_number }}
                    </button>
                @endforeach
            </div>

            @foreach ($purchaseOrders as $purchaseOrder)
                @if ($activePoId === (int) $purchaseOrder->id)
                <section class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <p class="text-xs text-gray-500">PO Number</p>
                            <p class="mt-1 font-semibold">{{ $purchaseOrder->po_number }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <p class="text-xs text-gray-500">Customer</p>
                            <p class="mt-1 font-semibold">
                                {{ $purchaseOrder->customer?->customer_name ?? '-' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <p class="text-xs text-gray-500">Month Order</p>
                            @php
                                $rawOrderMonth = trim((string) ($purchaseOrder->order_month ?? ''));
                                $monthNumber = is_numeric($rawOrderMonth)
                                    ? (int) $rawOrderMonth
                                    : (int) (\Illuminate\Support\Carbon::parse('1 ' . $rawOrderMonth . ' 2000')->format('n'));
                                $monthLabel = $monthNumber >= 1 && $monthNumber <= 12
                                    ? strtoupper(\Illuminate\Support\Carbon::create(2000, $monthNumber, 1)->format('M'))
                                    : strtoupper(substr($rawOrderMonth, 0, 3));
                                $monthOrderLabel = trim($monthLabel . ' ' . (string) ($purchaseOrder->order_year ?? ''));
                            @endphp
                            <p class="mt-1 font-semibold">{{ $monthOrderLabel !== '' ? $monthOrderLabel : '-' }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <p class="text-xs text-gray-500">Category</p>
                            <p class="mt-1 font-semibold">{{ $purchaseOrder->po_category ?? '-' }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <p class="text-xs text-gray-500">ETD</p>
                            <p class="mt-1 font-semibold">
                                {{ $purchaseOrder->etd?->format('d M Y') ?? 'Not Scheduled' }}
                            </p>
                        </div>
                    </div>

                    @if ($purchaseOrder->etdSchedules->isNotEmpty())
                        <div class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-800">
                            <p class="mb-2 font-medium">ETD Schedule</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($purchaseOrder->etdSchedules as $schedule)
                                    <span class="rounded-md border border-gray-200 bg-white px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-900">
                                        {{ $schedule->slot_name }}
                                        · {{ $schedule->etd_date?->format('d M Y') ?? '-' }}
                                        · {{ number_format($schedule->quantity) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @php
                        $colourGroups = $purchaseOrder->details->groupBy(
                            fn ($detail) => $detail->item?->article_colour_id ?? 'no-colour'
                        );
                    @endphp

                    @foreach ($colourGroups as $colourId => $colourDetails)
                        @php
                            $firstItem = $colourDetails->first()?->item;
                            $colourName = $firstItem?->articleColour?->colour_name
                                ?? $firstItem?->articleColour?->name
                                ?? ($colourId === 'no-colour' ? 'Unassigned Colour' : 'Colour');
                            $detailsBySize = $colourDetails->filter(
                                fn ($detail) => $detail->item && in_array((int) $detail->item->size, $sizes, true)
                            )->keyBy(fn ($detail) => (int) $detail->item->size);

                            // Total hanya untuk size yang ditampilkan (28–47).
                            $orderTotal = $detailsBySize->sum('quantity');

                            $productionTotal = $detailsBySize->sum(
                                fn ($detail) => $detail->allocationDetails
                                    ->filter(fn ($allocation) => $allocation->allocationDocument?->status === 'Posted')
                                    ->sum('quantity')
                            );

                            $remainingTotal = max(0, $orderTotal - $productionTotal);

                            $newAllocationTotal = $detailsBySize->sum(
                                fn ($detail) => (int) ($newAllocations[$detail->id] ?? 0)
                            );

                            $totalPercentage = $orderTotal > 0
                                ? ($productionTotal / $orderTotal) * 100
                                : null;

                            $previewRows = $detailsBySize->mapWithKeys(
                                fn ($detail, $size) => [$size => $allocationPreview[$detail->id] ?? null]
                            );
                            $remainingTargetTotal = $previewRows->sum(
                                fn ($row) => (int) ($row['remaining_target_after_input'] ?? 0)
                            );
                            $availableProductionTotal = $previewRows->sum(
                                fn ($row) => (int) ($row['available_production'] ?? 0)
                            );
                            $remainingProductionTotal = $previewRows->sum(
                                fn ($row) => (int) ($row['remaining_production'] ?? 0)
                            );
                        @endphp

                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                            <div class="border-b border-gray-200 bg-gray-50 px-3 py-3 dark:border-gray-700 dark:bg-gray-800">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="font-semibold">{{ $colourName }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $firstItem?->item_code ?? 'Item codes by size' }}
                                        </p>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        Order: {{ number_format($orderTotal) }}
                                        · Posted Allocation: {{ number_format($productionTotal) }}
                                    </p>
                                </div>
                            </div>

                            <table class="min-w-[1100px] w-full text-sm">
                                <thead class="bg-white dark:bg-gray-900">
                                    <tr>
                                        <th class="sticky left-0 z-10 min-w-44 bg-gray-50 px-3 py-3 text-left dark:bg-gray-800">Status</th>
                                        @foreach ($sizes as $size)
                                            <th class="min-w-16 px-2 py-3 text-right">{{ $size }}</th>
                                        @endforeach

                                        <th class="min-w-24 bg-gray-100 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Order</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right">
                                                {{ number_format((int) ($detailsBySize->get($size)?->quantity ?? 0)) }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ number_format($orderTotal) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Production</th>
                                        @foreach ($sizes as $size)
                                            @php
                                                $detail = $detailsBySize->get($size);
                                                $postedQty = $detail
                                                    ? $detail->allocationDetails
                                                        ->filter(fn ($allocation) => $allocation->allocationDocument?->status === 'Posted')
                                                        ->sum('quantity')
                                                    : 0;
                                            @endphp
                                            <td class="px-2 py-3 text-right">
                                                {{ number_format($postedQty) }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ number_format($productionTotal) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-primary-50/30 dark:bg-primary-950/10">
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">(-) Order</th>
                                        @foreach ($sizes as $size)
                                            @php
                                                $detail = $detailsBySize->get($size);
                                                $orderQty = (int) ($detail?->quantity ?? 0);
                                                $postedQty = $detail
                                                    ? $detail->allocationDetails
                                                        ->filter(fn ($allocation) => $allocation->allocationDocument?->status === 'Posted')
                                                        ->sum('quantity')
                                                    : 0;
                                                $manualQty = $detail ? (int) ($newAllocations[$detail->id] ?? 0) : 0;
                                                $previewRemainingOrder = max(0, $orderQty - $postedQty - $manualQty);
                                            @endphp
                                            <td class="px-2 py-3 text-right">
                                                {{ number_format($previewRemainingOrder) }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ number_format(max(0, $orderTotal - $productionTotal - $newAllocationTotal)) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-primary-50/30 dark:bg-primary-950/10">
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">%</th>
                                        @foreach ($sizes as $size)
                                            @php
                                                $detail = $detailsBySize->get($size);
                                                $orderQty = (int) ($detail?->quantity ?? 0);
                                                $postedQty = $detail
                                                    ? $detail->allocationDetails
                                                        ->filter(fn ($allocation) => $allocation->allocationDocument?->status === 'Posted')
                                                        ->sum('quantity')
                                                    : 0;
                                                $manualQty = $detail ? (int) ($newAllocations[$detail->id] ?? 0) : 0;
                                                $previewAllocatedQty = $postedQty + $manualQty;
                                            @endphp
                                            <td class="px-2 py-3 text-right">
                                                {{ $orderQty > 0 ? number_format(min(100, ($previewAllocatedQty / $orderQty) * 100), 1) . '%' : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ $orderTotal > 0 ? number_format(min(100, (($productionTotal + $newAllocationTotal) / $orderTotal) * 100), 1) . '%' : '—' }}
                                        </td>
                                    </tr>

                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Delivery</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right text-gray-400">—</td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">
                                            —
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">(-) Delivery</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right text-gray-400">—</td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">
                                            —
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Stock Total</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right text-gray-400">—</td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">
                                            —
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Release Inspection</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right text-gray-400">—</td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">
                                            —
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Ready to Inspect</th>
                                        @foreach ($sizes as $size)
                                            <td class="px-2 py-3 text-right text-gray-400">—</td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">
                                            —
                                        </td>
                                    </tr>
                                    <tr class="bg-primary-50/50 dark:bg-primary-950/20">
                                        <th class="sticky left-0 bg-primary-50 px-3 py-3 text-left font-semibold dark:bg-primary-950">New Allocation</th>
                                        @foreach ($sizes as $size)
                                            @php $detail = $detailsBySize->get($size); @endphp
                                            <td class="px-1 py-2">
                                                @if ($detail)
                                                    <input
                                                        wire:key="allocation-input-{{ $selectedArticleId }}-{{ $purchaseOrder->id }}-{{ $detail->id }}"
                                                        type="number"
                                                        min="0"
                                                        step="1"
                                                        inputmode="numeric"
                                                        wire:model.live.debounce.400ms="newAllocations.{{ $detail->id }}"  
                                                    >
                                                @else
                                                    <span class="block text-center text-gray-400">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="bg-primary-100 px-3 py-2 text-right font-bold dark:bg-primary-900">
                                            {{ number_format($newAllocationTotal) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-gray-50 dark:bg-gray-800/60">
                                        <th class="sticky left-0 bg-gray-50 px-3 py-3 text-left dark:bg-gray-800">Priority Target</th>
                                        @foreach ($sizes as $size)
                                            @php $row = $previewRows->get($size); @endphp
                                            <td class="px-2 py-3 text-right text-xs">
                                                @if (! $row || $row['target_percentage'] === null)
                                                    <span class="text-gray-400">Completed</span>
                                                @else
                                                    <span class="font-medium">{{ $row['target_percentage'] }}%</span>
                                                    <span class="block text-gray-500">{{ number_format($row['target_quantity']) }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-100 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">—</td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Remaining Target</th>
                                        @foreach ($sizes as $size)
                                            @php $row = $previewRows->get($size); @endphp
                                            <td class="px-2 py-3 text-right">
                                                {{ $row ? number_format($row['remaining_target_after_input']) : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ number_format($remainingTargetTotal) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sticky left-0 bg-white px-3 py-3 text-left dark:bg-gray-900">Available Production (Before Input)</th>
                                        @foreach ($sizes as $size)
                                            @php $row = $previewRows->get($size); @endphp
                                            <td class="px-2 py-3 text-right">
                                                {{ $row ? number_format($row['available_production']) : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-50 px-3 py-3 text-right font-bold dark:bg-gray-800">
                                            {{ number_format($availableProductionTotal) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-emerald-50/60 dark:bg-emerald-950/20">
                                        <th class="sticky left-0 bg-emerald-50 px-3 py-3 text-left font-semibold dark:bg-emerald-950">
                                            <span class="block">Unallocated Production</span>
                                            <span class="mt-1 block text-xs font-normal text-gray-500 dark:text-gray-400">Remaining stock after entering all POs related to the Article</span>
                                        </th>
                                        @foreach ($sizes as $size)
                                            @php $row = $previewRows->get($size); @endphp
                                            <td class="px-2 py-3 text-right font-semibold">
                                                {{ $row ? number_format($row['remaining_production']) : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="bg-emerald-100 px-3 py-3 text-right font-bold dark:bg-emerald-900">
                                            {{ number_format($remainingProductionTotal) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-gray-50 dark:bg-gray-800/60">
                                        <th class="sticky left-0 bg-gray-50 px-3 py-3 text-left dark:bg-gray-800">Preview Status</th>
                                        @foreach ($sizes as $size)
                                            @php $row = $previewRows->get($size); @endphp
                                            <td class="px-2 py-3 text-right text-xs">
                                                @php $status = $row['status'] ?? '—'; @endphp
                                                @if ($status === 'Ready')
                                                    <span class="font-semibold text-success-600">Ready</span>
                                                @elseif ($status === 'Exceeds Target' || $status === 'Insufficient Production')
                                                    <span class="font-semibold text-danger-600">{{ $status }}</span>
                                                @elseif ($status === 'Completed')
                                                    <span class="text-gray-500">Completed</span>
                                                @else
                                                    <span class="text-gray-400">{{ $status }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="bg-gray-100 px-3 py-3 text-right text-gray-400 dark:bg-gray-800">—</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="flex flex-wrap justify-between gap-2 border-t border-gray-200 bg-gray-50 px-3 py-3 text-sm dark:border-gray-700 dark:bg-gray-800">
                                <span class="text-gray-500">
                                    Manual input preview · Not saved as allocation yet
                                </span>
                                <span class="font-semibold">
                                    New Allocation Total: {{ number_format($newAllocationTotal) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </section>
                @endif
            @endforeach
        </div>
    @endif

    <p class="text-xs text-gray-500">
        Delivery, Stock, and Inspection figures are placeholders until their respective modules are integrated.
        All POs related to the selected Article accept New Allocation input while this document is Draft. Preview validates Priority Target and shared available production;
        it does not save allocation details or consume production.
    </p>
</div>
