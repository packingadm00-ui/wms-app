
@php
    $allocationSequence = $preview['allocation_sequence'] ?? [];
@endphp

<div class="space-y-4">
    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-3 py-3">Priority</th>
                    <th class="px-3 py-3">PO Number</th>
                    <th class="px-3 py-3">ETD</th>
                    <th class="px-3 py-3">Category</th>
                    <th class="px-3 py-3">Item Code</th>
                    <th class="px-3 py-3 text-right">Order Qty</th>
                    <th class="px-3 py-3 text-right">Target %</th>
                    <th class="px-3 py-3 text-right">Required</th>
                    <th class="px-3 py-3 text-right">Available</th>
                    <th class="px-3 py-3 text-right">New Allocation</th>
                    <th class="px-3 py-3 text-right">Shortage</th>
                    <th class="px-3 py-3">Status</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($allocationSequence as $row)
                    @php
                        $itemPreview = $row['preview'];
                        $requirement = $itemPreview['requirement'] ?? null;
                        $status = $itemPreview['status'] ?? '-';

                        $statusClass = match ($status) {
                            'Ready' => 'bg-success-50 text-success-700 dark:bg-success-400/10 dark:text-success-400',
                            'Completed' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                            'Insufficient Stock' => 'bg-danger-50 text-danger-700 dark:bg-danger-400/10 dark:text-danger-400',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp

                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-3 py-3">
                            {{ $requirement['priority_order'] ?? '-' }}
                        </td>

                        <td class="px-3 py-3 font-medium">
                            {{ $row['po_number'] ?? '-' }}
                        </td>

                        <td class="px-3 py-3 whitespace-nowrap">
                            {{ $row['etd'] ?? '-' }}
                        </td>

                        <td class="px-3 py-3">
                            {{ $row['po_category'] ?? '-' }}
                        </td>

                        <td class="px-3 py-3">
                            {{ $row['item_code'] ?? '-' }}
                        </td>

                        <td class="px-3 py-3 text-right">
                            {{ number_format($row['order_quantity'] ?? 0) }}
                        </td>

                        <td class="px-3 py-3 text-right">
                            {{ $requirement['target_percentage'] ?? '-' }}
                            {{ $requirement ? '%' : '' }}
                        </td>

                        <td class="px-3 py-3 text-right">
                            {{ number_format($requirement['additional_quantity'] ?? 0) }}
                        </td>

                        <td class="px-3 py-3 text-right">
                            {{ number_format($itemPreview['available_quantity'] ?? 0) }}
                        </td>

                        <td class="px-3 py-3 text-right font-semibold">
                            {{ number_format($itemPreview['allocatable_quantity'] ?? 0) }}
                        </td>

                        <td class="px-3 py-3 text-right">
                            {{ number_format($itemPreview['shortage_quantity'] ?? 0) }}
                        </td>

                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $statusClass }}">
                                {{ $status }}
                            </span>
                        </td>
                        <th class="px-3 py-3">Production Sources</th>
                        <td class="px-3 py-3">
                            @forelse ($itemPreview['sources'] ?? [] as $source)
                                <div class="mb-1 whitespace-nowrap">
                                    Receipt #{{ $source['production_receipt_id'] }}
                                    <span class="text-gray-500">
                                        ({{ number_format($source['quantity']) }})
                                    </span>
                                </div>
                            @empty
                                <span class="text-gray-400">-</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="px-3 py-8 text-center text-gray-500">
                            No allocation preview available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
