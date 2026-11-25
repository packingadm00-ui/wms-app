@php
    $record->loadMissing([
        'selectedPurchaseOrders',
        'details.item',
        'details.purchaseOrderDetail.purchaseOrder',
        'details.sources',
        'rules',
        'createdBy',
        'postedBy',
        'reversedBy',
    ]);

    $details = $record->details;

    $totalAllocation = $details->sum('quantity');

    $totalSource = $details->sum(
        fn ($detail) => $detail->sources->sum('quantity')
    );

    $totalSourceLines = $details->sum(
        fn ($detail) => $detail->sources->count()
    );

    $totalPO = $record->selectedPurchaseOrders->count();

    $totalItems = $details->unique('item_id')->count();

    $totalRules = $record->rules->where('is_active', true)->count();
@endphp

<div class="space-y-5">

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Selected Purchase Orders</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($totalPO) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Allocation Lines</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($details->count()) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Unique Items / Sizes</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($totalItems) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Total Allocation Quantity</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($totalAllocation) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Production Source Quantity</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($totalSource) }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Production Source Lines</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($totalSourceLines) }}
            </p>
        </div>

    </div>

    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h3 class="mb-4 font-semibold">Allocation Document Information</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <p class="text-sm text-gray-500">Allocation Number</p>
                <p class="font-medium">{{ $record->allocation_number }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Allocation Date</p>
                <p class="font-medium">
                    {{ $record->allocation_date?->format('d M Y') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Document Status</p>
                <p class="font-medium">{{ $record->status }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Active Priority Rules</p>
                <p class="font-medium">{{ number_format($totalRules) }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Created By</p>
                <p class="font-medium">{{ $record->createdBy?->name ?? '-' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Posted By</p>
                <p class="font-medium">{{ $record->postedBy?->name ?? '-' }}</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h3 class="mb-4 font-semibold">Priority Rule Snapshot</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-3 py-3">Priority</th>
                        <th class="px-3 py-3">PO Category</th>
                        <th class="px-3 py-3 text-right">Target</th>
                        <th class="px-3 py-3">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($record->rules->sortBy('priority_order') as $rule)
                        <tr>
                            <td class="px-3 py-3">
                                {{ $rule->priority_order }}
                            </td>
                            <td class="px-3 py-3">
                                {{ $rule->po_category }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ $rule->target_percentage }}%
                            </td>
                            <td class="px-3 py-3">
                                {{ $rule->is_active ? 'Active' : 'Inactive' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-4 text-center text-gray-500">
                                No priority rules available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($record->reversed_at)
        <div class="rounded-xl border border-danger-200 p-4 dark:border-danger-800">
            <h3 class="font-semibold text-danger-600">Reversal Information</h3>

            <p class="mt-2 text-sm">
                Reversed By: {{ $record->reversedBy?->name ?? '-' }}
            </p>

            <p class="text-sm">
                Reversed At: {{ $record->reversed_at->format('d M Y, H:i:s') }}
            </p>

            <p class="mt-2 text-sm">
                Reason: {{ $record->reversal_reason ?? '-' }}
            </p>
        </div>
    @endif

</div>
