<x-filament-panels::page>
    <style>[x-cloak] { display: none !important; }</style>
    @php
        // Group the Livewire search result by Article No for the search-result cards.
        $articleGroups = $this->searchResults->groupBy('article_no');
    @endphp
    <div class="space-y-6 pb-6" x-data="{ activeTab: 'search' }">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-gray">New Delivery</h2><p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Select available Release Inspection stock. One document can contain multiple PO and Article lines for one Ship To.</p></div>
            <a href="{{ \App\Filament\Pages\DeliveryList::getUrl() }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-300">← Back to Delivery List</a>
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex items-center gap-2"><x-heroicon-o-clipboard-document-list class="h-5 w-5 text-primary-600"/><h3 class="font-semibold text-gray-900 dark:text-gray">Delivery Header</h3><span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Draft</span></div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div><label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Delivery Date *</label><input type="date" wire:model="deliveryDate" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray">@error('deliveryDate')<p class="mt-1 text-xs text-danger-600">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Notes</label><input wire:model="notes" type="text" placeholder="Delivery notes" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray"></div>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Customer dan Ship To akan mengikuti PO yang dipilih. PO dengan Customer atau alamat tujuan berbeda harus dibuat dalam dokumen terpisah.</p>
        </section>

        {{-- TAB NAVIGATION --}}
        <div class="flex gap-2 border-b border-gray-200 dark:border-gray-700">
            <button type="button" @click="activeTab = 'search'"
                :class="activeTab === 'search' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="border-b-2 px-4 py-3 text-sm font-semibold">
                Search Stock
            </button>
            <button type="button" @click="activeTab = 'selected'"
                :class="activeTab === 'selected' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="border-b-2 px-4 py-3 text-sm font-semibold">
                Selected Items
                <span class="ml-1 rounded-full bg-primary-100 px-2 py-0.5 text-xs text-primary-700">{{ count($selectedItems) }}</span>
            </button>
        </div>

        {{-- TAB 1: SEARCH STOCK --}}
        <section x-show="activeTab === 'search'" x-cloak class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div><h3 class="font-semibold text-gray-900 dark:text-gray">Search Release Inspection Stock</h3><p class="mt-1 text-xs text-gray-500">Only positive available Release Inspection balance is displayed. Search by Article No, then add the Article to this Delivery.</p></div><span class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Release Stock · Available</span></div>
            <div class="relative mb-4">
                
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search Article No..."
                       class="w-full rounded-lg border-gray-300 bg-white py-2.5 pl-9 pr-3 text-sm shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
            </div>

            <div class="mb-3 flex items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
                <span>{{ $this->searchResults->pluck('article_no')->filter()->unique()->count() }} Article No found · {{ $this->searchResults->count() }} available size rows</span>
                <span class="hidden sm:inline">Search Article No, then Add Article to the document</span>
            </div>

            <div class="space-y-4">
                @forelse ($articleGroups as $articleNo => $articleRows)
                    @php
                        $articleFirst = $articleRows->first();
                        $destinationGroups = $articleRows->groupBy(fn ($r) => implode('|', [$r->customer_id, $r->customer_address_id ?? 'null']));
                        $totalAvailable = (int) $articleRows->sum('available_qty');
                    @endphp
                    <article wire:key="release-article-{{ md5((string) $articleNo) }}" class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                        <div class="flex flex-col gap-3 border-b border-gray-100 bg-gray-50 px-3 py-3 dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-gray-900 dark:text-gray">{{ $articleNo }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $articleFirst->article_name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $articleRows->pluck('purchase_order_id')->unique()->count() }} PO · {{ number_format($totalAvailable) }} pairs available across {{ $destinationGroups->count() }} Ship To</p>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Select the matching Ship To below to add this Article</span>
                        </div>

                        <div class="space-y-4 p-3 sm:p-4">
                            @foreach ($destinationGroups as $destinationKey => $destinationRows)
                                @php
                                    $destinationFirst = $destinationRows->first();
                                    $poColourGroups = $destinationRows->groupBy(fn ($r) => implode('|', [$r->purchase_order_id, $r->colour_name]));
                                    $destinationAvailable = (int) $destinationRows->sum('available_qty');
                                @endphp
                                <div class="rounded-lg border border-blue-200 bg-blue-50/50 p-3 dark:border-blue-900 dark:bg-blue-950/20">
                                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-semibold text-gray-900 dark:text-gray">{{ $destinationFirst->customer_name }} · {{ $destinationFirst->address_name ?: 'Ship To default' }}</p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $destinationFirst->city }} · {{ $poColourGroups->count() }} PO / Colour lines · {{ number_format($destinationAvailable) }} pairs available</p>
                                        </div>
                                        <button type="button" wire:click="addArticle(@js((string) $articleNo), {{ (int) $destinationFirst->customer_id }}, @js($destinationFirst->customer_address_id ? (int) $destinationFirst->customer_address_id : null))" wire:loading.attr="disabled" wire:target="addArticle"
                                                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-gray shadow-sm transition hover:bg-primary-500 disabled:opacity-50">
                                            <x-heroicon-m-plus class="h-4 w-4" /> Add Article
                                        </button>
                                    </div>
                                    <div class="space-y-3">
                                        @foreach ($poColourGroups as $poColourGroup)
                                            @php $first = $poColourGroup->first(); $bySize = $poColourGroup->keyBy(fn ($r) => (int) $r->size); @endphp
                                            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                                                    <div><span class="text-xs font-semibold text-gray-900 dark:text-gray">{{ $first->po_number }}</span><span class="text-xs text-gray-500 dark:text-gray-400"> · {{ $first->colour_name }}</span></div>
                                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Price follows PO Detail / size</span>
                                                </div>
                                                <div class="overflow-x-auto overscroll-x-contain">
                                                    <table class="border-collapse text-center text-xs" style="width:1240px;min-width:1240px;table-layout:fixed">
                                                        <colgroup><col style="width:150px">@foreach (range(28,47) as $size)<col style="width:54px">@endforeach</colgroup>
                                                        <thead><tr class="bg-slate-800 text-gray dark:bg-slate-700"><th class="sticky left-0 z-20 border-b border-r border-slate-600 bg-slate-800 px-3 py-2.5 text-left font-bold dark:bg-slate-700">SIZE</th>@foreach (range(28,47) as $size)<th class="border-b border-r border-slate-600 px-1 py-2.5 text-center font-bold tabular-nums">{{ $size }}</th>@endforeach</tr></thead>
                                                        <tbody>
                                                            <tr class="border-t border-gray-100 dark:border-gray-800"><th class="sticky left-0 z-10 bg-gray-50 px-3 py-2 text-left font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">Available</th>@foreach (range(28,47) as $size)@php $r=$bySize->get($size); @endphp<td class="px-1 py-2 tabular-nums">{{ $r ? number_format($r->available_qty) : '—' }}</td>@endforeach</tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700">
                        @if (trim($search) === '') Enter an Article No to search positive Release Inspection stock.
                        @else No available Release Inspection stock matches this Article No. @endif
                    </div>
                @endforelse
            </div>
        </section>

        {{-- TAB 2: SELECTED ITEMS --}}
        <section x-show="activeTab === 'selected'" x-cloak class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><div><h3 class="font-semibold text-gray-900 dark:text-gray">Selected Delivery Items</h3><p class="mt-1 text-xs text-gray-500">Matrix size 28–47. Enter Delivery Qty on the selected sizes.</p></div><span class="rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">{{ count($selectedItems) }} size rows</span></div>
            @error('selectedItems')<div class="mb-3 rounded-lg bg-danger-50 p-3 text-sm text-danger-700">{{ $message }}</div>@enderror
            @forelse($this->selectedGroups as $group)
                <div wire:key="delivery-po-group-{{ md5($group['po_number'].'|'.$group['article_no'].'|'.$group['colour_name']) }}" class="mb-4 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-gray-50 px-4 py-3 dark:bg-gray-800"><div><div class="font-semibold text-gray-900 dark:text-gray">{{ $group['po_number'] }} · {{ $group['customer_name'] }}</div><div class="text-xs text-gray-500">{{ $group['article_no'] }} · {{ $group['article_name'] }} · {{ $group['colour_name'] }}</div></div><span class="text-xs text-gray-500">Selected size matrix</span></div>
                    <div class="overflow-x-auto"><table class="min-w-[1550px] w-full text-center text-xs"><thead><tr class="bg-slate-800 text-gray dark:bg-slate-700"><th class="sticky left-0 z-20 min-w-28 border-b border-r border-slate-600 bg-slate-800 px-3 py-2.5 text-left font-bold dark:bg-slate-700">SIZE / INFO</th>@foreach(range(28,47) as $size)<th class="min-w-[66px] border-b border-r border-slate-600 px-1 py-2.5 text-center font-bold tabular-nums">{{ $size }}</th>@endforeach</tr></thead><tbody>
                        @foreach(['available_qty'=>'Available','quantity'=>'Delivery','balance'=>'Balance'] as $field=>$label)
                            <tr class="border-t border-gray-100 dark:border-gray-800"><th class="sticky left-0 z-10 bg-white px-3 py-2 text-left font-semibold text-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ $label }}</th>@foreach(range(28,47) as $size)@php $line=$group['sizes'][$size]??null; @endphp<td class="px-1 py-2 tabular-nums">@if(!$line)<span class="text-gray-300">—</span>@elseif($field==='quantity')<input type="number" min="0" max="{{ $line['available_qty'] }}" wire:key="delivery-qty-{{ $line['key'] }}" wire:model.live.debounce.300ms="selectedItems.{{ $line['key'] }}.quantity" class="w-[58px] rounded-md border-gray-300 px-1 py-1 text-center text-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray">@elseif($field==='balance')<span @class(['font-semibold', 'text-danger-600' => (int)$line['available_qty']-(int)($line['quantity']??0)<0])>{{ number_format((int)$line['available_qty']-(int)($line['quantity']??0)) }}</span>@elseif(in_array($field,['hpp','inc_ppn'])){{ number_format((float)$line[$field],0,',','.') }}@elseif($field==='ppn_percentage'){{ number_format((float)$line[$field],2,',','.') }}%@else{{ number_format((int)$line[$field]) }}@endif</td>@endforeach</tr>
                        @endforeach
                        <tr class="border-t border-gray-100 dark:border-gray-800"><th class="sticky left-0 z-10 bg-white px-3 py-2 text-left dark:bg-gray-900">Remove</th>@foreach(range(28,47) as $size)@php $line=$group['sizes'][$size]??null; @endphp<td class="px-1 py-2">@if($line)<button wire:click="removeStock('{{ $line['key'] }}')" class="text-xs font-semibold text-danger-600 hover:text-danger-500">Remove</button>@else—@endif</td>@endforeach</tr>
                    </tbody></table></div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700">No items selected yet. Search Release Inspection stock above and add sizes to this document.</div>
            @endforelse
        </section>

        <div class="relative mt-4 w-full rounded-xl border border-gray-200 bg-white px-4 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs"><span class="text-gray-500">Total Qty</span><div class="text-base font-bold text-gray-900 dark:text-gray">{{ number_format($this->totalQuantity) }} pairs</div></div>
                <button wire:click="saveDraft" wire:loading.attr="disabled" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-gray shadow-sm hover:bg-primary-500 disabled:opacity-50"><x-heroicon-m-check class="h-4 w-4"/><span wire:loading.remove wire:target="saveDraft">Save Delivery Draft</span><span wire:loading wire:target="saveDraft">Saving...</span></button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
