@php
    $service = app(\App\Services\AllocationService::class);

    $schedules = $record->etdSchedules()
        ->orderBy('etd_date')
        ->orderBy('id')
        ->get();

    $poDetails = $record->details()
        ->with('item')
        ->get()
        ->sortBy(fn ($detail) => (int) ($detail->item?->size ?? 0))
        ->values();

    $etdDetails = $service->getOrderedEtdScheduleDetails($record);

    $distribution = $etdDetails->keyBy(
        fn ($detail) => $detail->po_etd_schedule_id . '-' . $detail->item_id
    );
@endphp

<div class="overflow-x-auto">
    @if ($schedules->isEmpty())
        <p class="text-sm text-gray-500">
            No ETD schedules available.
        </p>
    @else
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="bg-gray-100 dark:bg-gray-800">
                    <th class="border p-3 text-left">Size</th>
                    @foreach ($schedules as $schedule)
                        <th class="border p-3 text-center">
                            {{ $schedule->slot_name }}
                            <div class="text-xs font-normal text-gray-500">
                                {{ $schedule->etd_date->format('d M Y') }}
                            </div>
                        </th>
                    @endforeach
                    <th class="border p-3 text-right">Total</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($poDetails as $poDetail)
                    @php
                        $rowTotal = 0;
                    @endphp

                    <tr>
                        <td class="border p-3">
                            <div class="font-medium">
                                {{ $poDetail->item?->size ?? '-' }}
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $poDetail->item?->item_code ?? '-' }}
                            </div>
                        </td>

                        @foreach ($schedules as $schedule)
                            @php
                                $detail = $distribution->get(
                                    $schedule->id . '-' . $poDetail->item_id
                                );

                                $quantity = (int) ($detail?->quantity ?? 0);
                                $rowTotal += $quantity;
                            @endphp

                            <td class="border p-3 text-center">
                                <div class="font-medium">
                                    {{ number_format($quantity) }}
                                </div>

                                @if ($detail)
                                    <span class="text-xs text-gray-500">
                                        {{ $detail->is_manual ? 'Manual' : 'Auto' }}
                                    </span>
                                @endif
                            </td>
                        @endforeach

                        <td class="border p-3 text-right font-semibold">
                            {{ number_format($rowTotal) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <tfoot>
                <tr class="bg-gray-100 dark:bg-gray-800 font-semibold">
                    <td class="border p-3">Total</td>

                    @php
                        $grandTotal = 0;
                    @endphp

                    @foreach ($schedules as $schedule)
                        @php
                            $slotTotal = (int) $etdDetails
                                ->where('po_etd_schedule_id', $schedule->id)
                                ->sum('quantity');

                            $grandTotal += $slotTotal;
                        @endphp

                        <td class="border p-3 text-center">
                            {{ number_format($slotTotal) }}
                        </td>
                    @endforeach

                    <td class="border p-3 text-right">
                        {{ number_format($grandTotal) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @endif
</div>
