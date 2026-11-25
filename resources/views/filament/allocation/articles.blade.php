<div class="space-y-6">

    {{-- PRODUCTION FILTERS --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">
            Production Filters
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Production Date
                </label>
                <input type="date"
                    wire:model.live="productionDateFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Production Hour From
                </label>
                <input type="time"
                    wire:model.live="hourFromFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Production Hour To
                </label>
                <input type="time"
                    wire:model.live="hourToFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Lori Number
                </label>
                <select wire:model.live="loriFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">All Lori</option>
                    @foreach ($filterOptions['loris'] as $lori)
                        <option value="{{ $lori }}">{{ $lori }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Production Line
                </label>
                <select wire:model.live="lineFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">All Lines</option>
                    @foreach ($filterOptions['lines'] as $line)
                        <option value="{{ $line }}">{{ $line }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                    Location / Warehouse
                </label>
                <select wire:model.live="locationFilter"
                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">All Locations</option>
                    @foreach ($filterOptions['locations'] as $id => $location)
                        <option value="{{ $id }}">{{ $location }}</option>
                    @endforeach
                </select>
            </div>

        </div>
    </div>

    {{-- FILTERED PRODUCTION --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                    Filtered Production
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Production sources matching the selected filters
                </p>
            </div>
            <span class="text-xs font-medium text-primary-600">
                {{ $productionData['filtered']->count() }} Articles
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-3">Article No</th>
                        <th class="px-3 py-3">Article Name</th>
                        <th class="px-3 py-3 text-right">Production</th>
                        <th class="px-3 py-3 text-right">Allocated</th>
                        <th class="px-3 py-3 text-right">Available</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($productionData['filtered'] as $article)
                        <tr @class([
                            'bg-primary-50 ring-1 ring-inset ring-primary-300 dark:bg-primary-950/40 dark:ring-primary-700' => (int) ($selectedArticleId ?? 0) === (int) $article['article_id'],
                        ])>
                            <td class="px-3 py-3">
                                <button
                                    type="button"
                                    wire:click="openPoStatusForArticle({{ $article['article_id'] }})"
                                    @class([
                                        'inline-flex items-center gap-2 rounded-md border px-2 py-1 font-semibold',
                                        'shadow-sm' => (int) ($selectedArticleId ?? 0) === (int) $article['article_id'],
                                        'text-primary-700 hover:bg-primary-50 hover:text-primary-900 dark:text-primary-300 dark:hover:bg-gray-800' => (int) ($selectedArticleId ?? 0) !== (int) $article['article_id'],
                                    ])
                                    @if ((int) ($selectedArticleId ?? 0) === (int) $article['article_id'])
                                        style="background-color:#1d4ed8 !important;color:#ffffff !important;border-color:#1e40af !important;"
                                    @else
                                        style="background-color:transparent;color:#1d4ed8;border-color:transparent;"
                                    @endif
                                >
                                    {{ $article['article_no'] }}
                                    @if ((int) ($selectedArticleId ?? 0) === (int) $article['article_id'])
                                        <span style="background-color:#1e40af;color:#ffffff;" class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">Working</span>
                                    @endif
                                </button>
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $article['article_name'] }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ number_format($article['production_quantity']) }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ number_format($article['allocated_quantity']) }}
                            </td>
                            <td class="px-3 py-3 text-right font-semibold">
                                {{ number_format($article['available_quantity']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-gray-500">
                                No matching production found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- OTHER AVAILABLE PRODUCTION --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                    Other Available Production
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Available production sources outside the selected filters
                </p>
            </div>
            <span class="text-xs font-medium text-primary-600">
                {{ $productionData['other']->count() }} Articles
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-3">Article No</th>
                        <th class="px-3 py-3">Article Name</th>
                        <th class="px-3 py-3 text-right">Production</th>
                        <th class="px-3 py-3 text-right">Allocated</th>
                        <th class="px-3 py-3 text-right">Available</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($productionData['other'] as $article)
                        <tr @class([
                            'bg-primary-50 ring-1 ring-inset ring-primary-300 dark:bg-primary-950/40 dark:ring-primary-700' => (int) ($selectedArticleId ?? 0) === (int) $article['article_id'],
                        ])>
                            <td class="px-3 py-3">
                                <button
                                    type="button"
                                    wire:click="openPoStatusForArticle({{ $article['article_id'] }})"
                                    @class([
                                        'inline-flex items-center gap-2 rounded-md border px-2 py-1 font-semibold',
                                        'shadow-sm' => (int) ($selectedArticleId ?? 0) === (int) $article['article_id'],
                                        'text-primary-700 hover:bg-primary-50 hover:text-primary-900 dark:text-primary-300 dark:hover:bg-gray-800' => (int) ($selectedArticleId ?? 0) !== (int) $article['article_id'],
                                    ])
                                    @if ((int) ($selectedArticleId ?? 0) === (int) $article['article_id'])
                                        style="background-color:#1d4ed8 !important;color:#ffffff !important;border-color:#1e40af !important;"
                                    @else
                                        style="background-color:transparent;color:#1d4ed8;border-color:transparent;"
                                    @endif
                                >
                                    {{ $article['article_no'] }}
                                    @if ((int) ($selectedArticleId ?? 0) === (int) $article['article_id'])
                                        <span style="background-color:#1e40af;color:#ffffff;" class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">Working</span>
                                    @endif
                                </button>
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-300">
                                {{ $article['article_name'] }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ number_format($article['production_quantity']) }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ number_format($article['allocated_quantity']) }}
                            </td>
                            <td class="px-3 py-3 text-right font-semibold">
                                {{ number_format($article['available_quantity']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-gray-500">
                                No other available production.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
