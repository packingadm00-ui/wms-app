@php
    $record->loadMissing([
        'createdBy',
        'postedBy',
        'reversedBy',
        'selectedPurchaseOrders',
        'details',
    ]);

    $events = collect([
        [
            'title' => 'Allocation Created',
            'user' => $record->createdBy?->name ?? '-',
            'date' => $record->created_at,
            'description' => 'Allocation document was created.',
        ],
        [
            'title' => 'Allocation Posted',
            'user' => $record->postedBy?->name ?? '-',
            'date' => $record->posted_at,
            'description' => 'Allocation document was officially posted.',
        ],
        [
            'title' => 'Allocation Reversed',
            'user' => $record->reversedBy?->name ?? '-',
            'date' => $record->reversed_at,
            'description' => $record->reversal_reason,
        ],
    ])
    ->filter(fn ($event) => $event['date'] !== null)
    ->sortBy('date')
    ->values();
@endphp

<div class="space-y-5">

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Allocation Number</p>
            <p class="mt-1 font-semibold">
                {{ $record->allocation_number }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Current Status</p>
            <p class="mt-1 font-semibold">
                {{ $record->status }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">Allocation Date</p>
            <p class="mt-1 font-semibold">
                {{ $record->allocation_date?->format('d M Y') ?? '-' }}
            </p>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h3 class="mb-5 font-semibold">Document Activity Timeline</h3>

        @forelse ($events as $event)
            <div class="relative flex gap-4 pb-6 last:pb-0">
                <div class="flex flex-col items-center">
                    <div class="h-3 w-3 rounded-full bg-primary-500"></div>

                    @if (!$loop->last)
                        <div class="mt-1 w-px flex-1 bg-gray-300 dark:bg-gray-600"></div>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <p class="font-semibold">
                        {{ $event['title'] }}
                    </p>

                    <p class="text-sm text-gray-500">
                        {{ $event['date']->format('d M Y, H:i:s') }}
                    </p>

                    <p class="mt-1 text-sm">
                        User: {{ $event['user'] }}
                    </p>

                    @if ($event['description'])
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $event['description'] }}
                        </p>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">
                No activity history available.
            </p>
        @endforelse
    </div>

    @if ($record->notes)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <h3 class="font-semibold">Document Notes</h3>
            <p class="mt-2 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">
                {{ $record->notes }}
            </p>
        </div>
    @endif

</div>
