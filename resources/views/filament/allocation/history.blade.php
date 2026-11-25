<div class="space-y-5">
    @if ($historyRows->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center dark:border-gray-700 dark:bg-gray-900">
            <div class="text-sm font-medium text-gray-700 dark:text-gray-200">
                No Posted Allocation History
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                No other Posted Allocation Document was found for the same Article No.
            </p>
        </div>
    @else
        @foreach ($historyRows as $row)
            <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-950">
                <header class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-900 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <a
                            href="{{ $row['url'] }}"
                            class="break-all text-base font-semibold text-primary-600 hover:text-primary-500 hover:underline dark:text-primary-400"
                        >
                            {{ $row['allocation_number'] }}
                        </a>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                            <span>Posted: {{ $row['posted_at']?->format('d M Y H:i') ?? '—' }} </span>
                           
                            <span> &nbsp|&nbsp </span>
                      
                            <span> Posted By: {{ $row['posted_by'] ?: '—' }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 self-start sm:self-center">
                        <span class="rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-400/10 dark:text-success-400">
                            Posted
                        </span>
                        <span class="rounded-lg bg-white px-3 py-2 text-right text-sm font-semibold tabular-nums text-gray-900 ring-1 ring-gray-200 dark:bg-gray-950 dark:text-white dark:ring-gray-700">
                            {{ number_format($row['quantity']) }}
                            <span class="block text-[10px] font-normal text-gray-500">Total pairs</span>
                        </span>
                    </div>
                </header>

                <div class="space-y-4 p-4 sm:p-5">
                    @foreach ($row['articles'] as $article)
                        <section class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold tracking-wide text-gray-900 dark:text-white">
                                    ARTICLE NO: {{ $article['article_no'] }}
                                </h3>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    Article Qty: <strong class="tabular-nums text-gray-700 dark:text-gray-200">{{ number_format($article['quantity']) }}</strong>
                                </span>
                            </div>

                            @if ($article['purchase_orders']->isNotEmpty())
                                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($article['purchase_orders'] as $purchaseOrder)
                                        <div class="rounded-lg border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-700 dark:bg-gray-900/60">
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <span class="break-all text-sm font-semibold text-gray-800 dark:text-gray-100">
                                                    {{ $purchaseOrder['po_number'] }}
                                                </span>
                                                <span class="rounded-md bg-primary-50 px-2 py-1 text-[11px] font-medium text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                                                    {{ $purchaseOrder['category'] ?: 'Uncategorized' }}
                                                </span>
                                            </div>
                                            <div class="mt-3 flex items-center justify-between border-t border-gray-200 pt-2 text-xs dark:border-gray-700">
                                                <span class="text-gray-500 dark:text-gray-400">Allocation Qty</span>
                                                <strong class="text-sm tabular-nums text-gray-900 dark:text-white">
                                                    {{ number_format($purchaseOrder['quantity']) }}
                                                </strong>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                                    No Purchase Order detail available for this Article.
                                </p>
                            @endif
                        </section>
                    @endforeach
                </div>
            </article>
        @endforeach

        <p class="text-xs text-gray-500 dark:text-gray-400">
            Only Allocation Documents with current status Posted are shown. Select an Allocation Document No. to open that document.
        </p>
    @endif
</div>
