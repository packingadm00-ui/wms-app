@php
    $kpis = $summary['kpis'] ?? [];
    $details = $summary['details'] ?? collect();
    $sources = $summary['sources'] ?? collect();
    $validations = $summary['validations'] ?? [];
    $formatQty = fn ($value) => number_format((int) $value, 0, ',', '.');
    $displayQty = fn ($value) => (int) $value === 0 ? '—' : $formatQty($value);
    $sizeRun = range(28, 47);
    $matrixGroups = $details
        ->groupBy(fn ($row) => implode('|', [
            $row->po_number ?? '',
            $row->po_category ?? '',
            $row->article_no ?: ($row->item_code ?? ''),
            $row->colour_code ?: ($row->colour_name ?? ''),
        ]))
        ->sortBy(function ($groupRows) {
            $first = $groupRows->first();

            return [
                mb_strtolower(trim((string) ($first->article_no ?: $first->item_code))),
                mb_strtolower(trim((string) ($first->po_number))),
                mb_strtolower(trim((string) ($first->po_category))),
                mb_strtolower(trim((string) ($first->colour_code ?: $first->colour_name))),
            ];
        }, SORT_REGULAR);
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Article', 'value' => $kpis['article_count'] ?? 0, 'hint' => 'In this document'],
            ['label' => 'Total PO', 'value' => $kpis['po_count'] ?? 0, 'hint' => 'PO with an allocation'],
            ['label' => 'Order Quantity', 'value' => $formatQty($kpis['order_quantity'] ?? 0), 'hint' => 'Order from the related PO details'],
            ['label' => 'Current Allocation', 'value' => $formatQty($kpis['current_allocation_quantity'] ?? 0), 'hint' => 'Quantity of this document'],
            ['label' => 'Previous Posted', 'value' => $formatQty($kpis['previous_posted_quantity'] ?? 0), 'hint' => 'Allocation Posted earlier'],
            ['label' => 'Remaining Order', 'value' => $formatQty($kpis['remaining_order_quantity'] ?? 0), 'hint' => 'After the previous allocation + this document'],
            ['label' => 'Production Assigned', 'value' => $formatQty($kpis['source_allocation_quantity'] ?? 0), 'hint' => 'The production source attached to the document'],
            ['label' => 'Available on Sources', 'value' => $formatQty($kpis['source_available_quantity'] ?? 0), 'hint' => 'The remaining part of the receipt used for documents'],
        ] as $card)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $card['value'] }}</div>
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $card['hint'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Document Fulfillment</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Previous Posted + Current Allocation compared with Order Quantity</p>
            </div>
            <div class="text-xl font-semibold tabular-nums text-gray-950 dark:text-white">
                {{ number_format((float) ($kpis['fulfillment_percentage'] ?? 0), 1, ',', '.') }}%
            </div>
        </div>
        <div class="mt-3 h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
            <div
                class="h-full rounded-full bg-primary-600"
                style="width: {{ min(100, max(0, (float) ($kpis['fulfillment_percentage'] ?? 0))) }}%"
            ></div>
        </div>
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            The percentage can exceed 100% if there is old data that needs to be checked. Order validation still remains a required limit when saving and posting.
        </p>
    </div>

    @if (($validations['order_exceeded'] ?? collect())->isNotEmpty() || ($validations['source_shortage'] ?? collect())->isNotEmpty())
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/30">
            <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">Items requiring attention</h3>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900 dark:text-amber-100">
                @foreach (($validations['order_exceeded'] ?? collect()) as $row)
                    <li>{{ $row->po_number }} — {{ $row->item_code }} / Size {{ $row->size }}: exceeding the order {{ $formatQty($row->total_after_current_document - $row->order_quantity) }} pairs.</li>
                @endforeach
                @foreach (($validations['source_shortage'] ?? collect()) as $row)
                    <li>{{ $row->receipt_number }} — {{ $row->item_code }} / Size {{ $row->size }}: production resources are lacking {{ $formatQty($row->draft_source_shortage) }} pairs.</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
            No overorders or shortages were found in the production sources linked to this document.
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Allocation Detail Summary — Size Matrix</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Quantity details per PO, Article, and Colour. Each size is shown as a column.</p>
        </div>

        @if ($details->isEmpty())
            <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                There are no Allocation Details in this document yet.
            </div>
        @else
            <div class="space-y-5 bg-gray-50/70 p-3 dark:bg-gray-950/20">
                @foreach ($matrixGroups as $groupRows)
                    @php
                        $first = $groupRows->first();
                        $rowsBySize = $groupRows->keyBy(fn ($row) => (string) $row->size);
                        $sumFor = fn ($field) => (int) $groupRows->sum($field);
                        $orderTotal = $sumFor('order_quantity');
                        $fulfilledTotal = $sumFor('previous_posted_quantity') + $sumFor('current_allocation_quantity');
                        $fulfillment = $orderTotal > 0 ? ($fulfilledTotal / $orderTotal) * 100 : 0;
                    @endphp
                    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="border-b border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800">
                            <div class="text-center">
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <h4 class="text-lg font-bold tracking-wide text-gray-950 dark:text-white">{{ $first->po_number }}</h4>
                                    @if ($first->po_category)
                                        <span class="inline-flex rounded-md bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">{{ $first->po_category }}</span>
                                    @endif
                                </div>
                                <div class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ $first->article_no ?: $first->item_code }}</span>
                                    <span class="mx-1 text-gray-400">|</span>
                                    <span>{{ $first->article_name }}</span>
                                    <span class="mx-1 text-gray-400">|</span>
                                    <span>{{ $first->colour_name ?: '—' }}@if ($first->colour_code) <span class="text-gray-400">({{ $first->colour_code }})</span>@endif</span>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full table-fixed divide-y divide-gray-200 text-sm dark:divide-gray-700">
                                <colgroup>
                                    <col style="width: 14%">
                                    @foreach ($sizeRun as $size)
                                        <col style="width: 3.4%">
                                    @endforeach
                                    <col style="width: 8%">
                                    <col style="width: 10%">
                                </colgroup>
                                <thead class="bg-white text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300">
                                    <tr>
                                        <th class="sticky left-0 z-10 bg-gray-50 px-3 py-2 text-left dark:bg-gray-800">Description</th>
                                        @foreach ($sizeRun as $size)
                                            <th class="px-1 py-2 text-center">{{ $size }}</th>
                                        @endforeach
                                        <th class="bg-gray-50 px-2 py-2 text-right dark:bg-gray-800">Total</th>
                                        <th class="bg-primary-50 px-2 py-2 text-center text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">Fulfillment</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach ([
                                        ['label' => 'Order', 'field' => 'order_quantity'],
                                        ['label' => 'Previous Posted', 'field' => 'previous_posted_quantity'],
                                        ['label' => 'Current Allocation', 'field' => 'current_allocation_quantity'],
                                        ['label' => 'Remaining Order', 'field' => 'remaining_order_quantity'],
                                    ] as $metricIndex => $metric)
                                        <tr>
                                            <th class="sticky left-0 z-10 whitespace-nowrap bg-white px-3 py-3 text-left font-medium text-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ $metric['label'] }}</th>
                                            @foreach ($sizeRun as $size)
                                                @php $cell = $rowsBySize->get((string) $size); @endphp
                                                <td class="px-1 py-3 text-center tabular-nums text-gray-800 dark:text-gray-200">{{ $displayQty($cell->{$metric['field']} ?? 0) }}</td>
                                            @endforeach
                                            <td class="bg-gray-50 px-2 py-3 text-right font-semibold tabular-nums dark:bg-gray-800">{{ $displayQty($sumFor($metric['field'])) }}</td>
                                            @if ($metricIndex === 0)
                                                <td rowspan="4" class="border-l border-gray-200 bg-primary-50/60 px-1 text-center align-middle dark:border-gray-700 dark:bg-primary-400/5">
                                                    <div class="text-lg font-bold tabular-nums text-primary-700 dark:text-primary-300">{{ number_format($fulfillment, 1, ',', '.') }}%</div>
                                                    <div class="mt-1 text-[9px] leading-tight text-gray-500 dark:text-gray-400">Posted + Current / Order</div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
            <div class="border-t border-gray-200 px-4 py-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
Setiap matrix menggunakan size run tetap 28–47. Nilai 0 atau ukuran tanpa quantity ditampilkan sebagai tanda (—).
            </div>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Production Source Summary</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The receipt that is the source of this allocation document</p>
        </div>

        @if ($sources->isEmpty())
            <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                No Production Source has been linked to the Allocation Detail yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th class="px-3 py-3 text-left">Receipt No.</th>
                            <th class="px-3 py-3 text-left">Production Date</th>
                            <th class="px-3 py-3 text-left">Article / Item</th>
                            <th class="px-3 py-3 text-left">Colour</th>
                            <th class="px-3 py-3 text-center">Size</th>
                            <th class="px-3 py-3 text-left">Line / Lori</th>
                            <th class="px-3 py-3 text-left">Location</th>
                            <th class="px-3 py-3 text-right">Receipt Qty</th>
                            <th class="px-3 py-3 text-right">This Document</th>
                            <th class="px-3 py-3 text-right">Available Now</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($sources as $source)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-3 font-medium text-gray-900 dark:text-white">{{ $source->receipt_number }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $source->production_date }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="font-medium">{{ $source->article_no ?: $source->item_code }}</div>
                                    <div class="text-xs text-gray-500">{{ $source->article_name }}</div>
                                </td>
                                <td class="px-3 py-3">{{ $source->colour_name ?: '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $source->size }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $source->line_name ?: '—' }} / {{ $source->lori_number ?: '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $source->location_name ?: '—' }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $formatQty($source->receipt_quantity) }}</td>
                                <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ $formatQty($source->document_source_quantity) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $formatQty($source->available_quantity) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold dark:bg-gray-800">
                        <tr>
                            <td colspan="8" class="px-3 py-3 text-right">Total</td>
                            <td class="px-3 py-3 text-right">{{ $formatQty($sources->sum('document_source_quantity')) }}</td>
                            <td class="px-3 py-3 text-right">{{ $formatQty($sources->sum('available_quantity')) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Note: Priority Target is a guide for allocation, not a maximum limit. Remaining Orders and production resource availability still follow mandatory validation when Saving and Posting.
    </p>
</div>
