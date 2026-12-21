<div class="space-y-4">
    @if (! $selectedArticleId)
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            First, select an Article on the Articles tab to see the ETD schedule for the related Purchase Order.
        </div>
    @elseif ($etdSchedules->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            There’s no ETD schedule for this article yet. The ETD schedule is still created and managed from the Purchase Order page.
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">PO Number</th>
                        <th class="whitespace-nowrap px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Article</th>
                        <th class="whitespace-nowrap px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Colour</th>
                        <th class="whitespace-nowrap px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Schedule</th>
                        <th class="whitespace-nowrap px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">ETD Date</th>
                        <th class="whitespace-nowrap px-3 py-3 text-right font-semibold text-gray-700 dark:text-gray-200">Scheduled Qty</th>
                        <th class="min-w-56 px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">Size Breakdown</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-900">
                    @foreach ($etdSchedules as $schedule)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-3 font-medium text-gray-900 dark:text-gray-100">
                                {{ $schedule->purchaseOrder?->po_number ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $schedule->article?->article_no ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $schedule->articleColour?->colour_name ?? '-' }}
                                @if ($schedule->articleColour?->colour_code)
                                    <span class="text-xs text-gray-500">({{ $schedule->articleColour->colour_code }})</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $schedule->slot_name }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $schedule->etd_date?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-medium tabular-nums text-gray-900 dark:text-gray-100">
                                {{ number_format((int) $schedule->quantity) }} pairs
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-300">
                                @php
                                    $sizeDetails = $schedule->details
                                        ->sortBy(fn ($detail) => (int) ($detail->item?->size ?? 0));
                                @endphp
                                @if ($sizeDetails->isEmpty())
                                    <span class="text-gray-400">No size detail</span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($sizeDetails as $detail)
                                            <span class="inline-flex whitespace-nowrap rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                                {{ $detail->item?->size ?? '?' }}: {{ number_format((int) $detail->quantity) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            This information is only for viewing. Schedule changes and size distribution are handled through the Purchase Order.
        </p>
    @endif
</div>
