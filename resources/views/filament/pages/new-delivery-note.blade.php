<x-filament-panels::page>
    <div class="space-y-5">
        <div class="flex items-center justify-between"><div><h2 class="text-xl font-bold">Create Delivery Note</h2><p class="text-sm text-gray-500">Pilih satu Delivery Posted, lalu cari Article No dan tambahkan semua size yang tersedia.</p></div><a href="{{ \App\Filament\Pages\DeliveryNoteList::getUrl() }}" class="text-sm text-primary-600">← Delivery Note List</a></div>
        <section class="rounded-xl border p-4 dark:border-gray-700">
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-medium">Source Delivery
                    <select wire:model.live="deliveryId" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Select Delivery Posted</option>@foreach($this->deliveries as $delivery)<option value="{{ $delivery->id }}">{{ $delivery->delivery_number }} · {{ $delivery->customer?->customer_name }} · {{ $delivery->delivery_date->format('d M Y') }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-medium">Delivery Note Date<input type="date" wire:model="noteDate" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"></label>
                <label class="text-sm font-medium">Vehicle / Expedition<select wire:model="vehicleId" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Use Delivery vehicle / Select</option>@foreach($this->vehicles as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->plate_number }} · {{ $vehicle->vehicle_code }}</option>@endforeach</select></label>
                <label class="text-sm font-medium">
                    Batch Kendaraan
                    <input
                        type="text"
                        wire:model="batch"
                        maxlength="50"
                        placeholder="Contoh: 1, 2, Pagi, Trip A"
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                    >
                </label>
                <label class="text-sm font-medium">Driver<input wire:model="driverName" placeholder="Driver name" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"></label>
                <label class="text-sm font-medium md:col-span-2">Notes<textarea wire:model="notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"></textarea></label>
                <label class="text-sm font-medium">
                    Size Code

                    <select wire:model.live="sizeCode"
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm">

                        <option value="A">Kode A (28-38)</option>
                        <option value="B">Kode B (36-46)</option>
                    </select>
                </label>
            </div>
            @if($this->delivery)<div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-800"><div class="font-semibold">{{ $this->delivery->delivery_number }} · {{ $this->delivery->customer?->customer_name }}</div><div class="text-xs text-gray-500">{{ $this->delivery->customerAddress?->address }} {{ $this->delivery->customerAddress?->city }}</div></div>@endif
        </section>

        @if($this->delivery)
            <section class="rounded-xl border p-4 dark:border-gray-700">
                <div class="mb-3"><h3 class="font-semibold">Add Article by Search</h3><p class="text-xs text-gray-500">Pencarian berdasarkan Article No. Hasil ditampilkan per PO / Article / Colour. Klik Add untuk memasukkan semua size yang masih tersedia.</p></div>
                <input type="text" wire:model.live.debounce.300ms="articleSearch" placeholder="Search Article No..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                @if(trim($articleSearch) !== '')
                    <div class="mt-3 overflow-x-auto rounded-lg border dark:border-gray-700">
                        <table class="w-full min-w-[900px] text-left text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800"><tr><th class="px-3 py-3">PO Number</th><th class="px-3 py-3">Article No</th><th class="px-3 py-3">Article Name</th><th class="px-3 py-3">Colour</th><th class="px-3 py-3">Available Sizes</th><th class="px-3 py-3">Sisa Delivery</th><th class="px-3 py-3 text-center">Action</th></tr></thead>
                            <tbody>
                            @forelse($this->searchResults as $result)
                                @php $first = $result['first']; $isAdded = collect($result['line_ids'])->every(fn($id) => isset($this->selectedGroups[(string)$id])); @endphp
                                <tr class="border-t dark:border-gray-700"><td class="px-3 py-3">{{ $first->purchaseOrderDetail->purchaseOrder->po_number }}</td><td class="px-3 py-3 font-semibold">{{ $first->item->article->article_no }}</td><td class="px-3 py-3">{{ $first->item->article->articleName->article_name ?? '' }}</td><td class="px-3 py-3">{{ $first->item->articleColour->colour_name }}</td><td class="px-3 py-3">{{ implode(', ', $result['sizes']) }}</td><td class="px-3 py-3">{{ number_format($result['available_total']) }}</td><td class="px-3 py-3 text-center">@if($isAdded)<span class="font-semibold text-success-600">Added</span>@else<button type="button" wire:click='addArticle(@json($result["line_ids"]))' class="font-semibold text-primary-600 hover:underline">Add</button>@endif</td></tr>
                            @empty<tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">Article No tidak ditemukan atau seluruh size sudah dialokasikan.</td></tr>@endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @php $selectedGroups = $this->selectedLines->groupBy(fn($line) => $line->purchaseOrderDetail->purchaseOrder->po_number.'|'.$line->item->article->article_no.'|'.$line->item->articleColour->colour_name); @endphp
            <section class="rounded-xl border p-4 dark:border-gray-700">
                <div class="mb-3 flex items-center justify-between"><div><h3 class="font-semibold">Selected Article – Delivery Note Quantity</h3><p class="text-xs text-gray-500">Semua size yang tersedia ditambahkan otomatis. Isi Qty yang akan dimasukkan ke Delivery Note ini.</p></div><span class="text-xs text-gray-500">{{ $selectedGroups->count() }} article group</span></div>
                @forelse($selectedGroups as $group)
                    @php $first=$group->first(); $bySize=$group->keyBy(fn($line)=>(int)$line->item->size); $lineIds=$group->pluck('id')->map(fn($id)=>(int)$id)->all(); @endphp
                    <div class="mb-4 overflow-x-auto rounded-lg border dark:border-gray-700">
                        <div class="flex items-center justify-between bg-gray-50 px-3 py-2 text-xs dark:bg-gray-800"><span class="font-semibold">{{ $first->purchaseOrderDetail->purchaseOrder->po_number }} · {{ $first->item->article->article_no }} · {{ $first->item->article->articleName->article_name ?? '' }} · {{ $first->item->articleColour->colour_name }}</span><button type="button" wire:click='removeArticle(@json($lineIds))' class="font-semibold text-danger-600">Remove</button></div>
                        <table class="min-w-[1180px] w-full table-fixed text-center text-xs"><colgroup><col style="width:145px">@foreach($this->sizeRange as $size)<col style="width:52px">@endforeach</colgroup><thead><tr class="bg-slate-800 text-gray"><th class="px-2 py-2 text-left">SIZE</th>@foreach($this->sizeRange as $size)<th class="px-1 py-2">{{ $size }}</th>@endforeach</tr></thead><tbody>
                            <tr class="border-t dark:border-gray-700"><th class="bg-gray-50 px-2 py-2 text-left dark:bg-gray-800">Delivery Balance</th>@foreach($this->sizeRange as $size)@php $line=$bySize->get($size); @endphp<td>{{ $line ? number_format($line->note_available) : '—' }}</td>@endforeach</tr>
                            <tr class="border-t dark:border-gray-700"><th class="bg-blue-50 px-2 py-2 text-left text-blue-800 dark:bg-blue-950 dark:text-blue-200">SJ Qty</th>@foreach($this->sizeRange as $size)@php $line=$bySize->get($size); @endphp<td class="p-1">@if($line)<input type="number" min="0" max="{{ $line->note_available }}" wire:model.number="quantities.{{ $line->id }}" class="w-full rounded border-gray-300 px-1 py-1 text-center text-xs dark:border-gray-600 dark:bg-gray-900">@else—@endif</td>@endforeach</tr>
                        </tbody></table>
                    </div>
                @empty<div class="rounded-lg border border-dashed p-8 text-center text-sm text-gray-500">Belum ada Article yang ditambahkan. Cari Article No di atas untuk memulai.</div>@endforelse
            </section>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 dark:border-gray-700"><div><div class="text-xs text-gray-500">Total SJ Quantity</div><div class="text-xl font-bold">{{ number_format(collect($quantities)->sum(fn($q)=>(int)$q)) }} pairs</div></div><button wire:click="saveDraft" wire:loading.attr="disabled" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-gray">Save Delivery Note Draft</button></div>
        @endif
    </div>
</x-filament-panels::page>
