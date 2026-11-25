@php
    $allocationDetails = $record->details()
        ->with([
            'purchaseOrderDetail.purchaseOrder.customer',
            'purchaseOrderDetail.item',
            'item',
            'sources.productionReceiptDetail.productionReceipt',
        ])
        ->orderBy('id')
        ->get();

    $totalQuantity = $allocationDetails->sum('quantity');
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Allocation Lines</p>
            <p class="mt-1 text-2xl font-semibold">
                {{ number_format($allocationDetails->count()) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Total Allocated Quantity</p>
            <p class="mt-1 text-2xl font-semibold">
                {{ number_format($totalQuantity) }}
            </p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-3 py-3">PO Number</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Item Code</th>
                    <th class="px-3 py-3">Size</th>
                    <th class="px-3 py-3 text-right">Allocation Qty</th>
                    <th class="px-3 py-3">Production Sources</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($allocationDetails as $detail)
                    @php
                        $poDetail = $detail->purchaseOrderDetail;
                        $purchaseOrder = $poDetail?->purchaseOrder;
                        $item = $detail->item;
                    @endphp

                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-3 py-3 font-medium">
                            {{ $purchaseOrder?->po_number ?? '-' }}
                        </td>

                        <td class="px-3 py-3">
                            {{ $purchaseOrder?->customer?->customer_name ?? '-' }}
                        </td>

                        <td class="px-3 py-3">
                            {{ $item?->item_code ?? '-' }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $item?->size ?? '-' }}
                        </td>

                        <td class="px-3 py-3 text-right font-semibold">
                            {{ number_format($detail->quantity) }}
                        </td>

                        <td class="px-3 py-3">
                            @forelse ($detail->sources as $source)
                                <div class="mb-1">
                                    Receipt #{{ $source->production_receipt_detail_id }}
                                    <span class="text-gray-500">
                                        ({{ number_format($source->quantity) }})
                                    </span>
                                </div>
                            @empty
                                <span class="text-gray-400">Not assigned</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-gray-500">
                            No allocation details have been added.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            @if ($allocationDetails->isNotEmpty())
                <tfoot class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <td colspan="4" class="px-3 py-3 text-right font-semibold">
                            TOTAL
                        </td>
                        <td class="px-3 py-3 text-right font-bold">
                            {{ number_format($totalQuantity) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
