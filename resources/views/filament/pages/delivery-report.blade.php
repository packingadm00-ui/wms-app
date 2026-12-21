<x-filament-panels::page>
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-950 dark:text-white">Delivery Report</h2>
            <p class="mt-1 text-sm text-gray-500">Detail pengiriman berdasarkan Delivery Document, PO, Article, Colour, dan Size.</p>
        </div>

        
        <x-filament::section>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold">Search</label>
                    <input wire:model.live.debounce.400ms="search" type="search" placeholder="Delivery / PO / Customer / Article" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Status</label>
                    <select wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All Status</option><option>Draft</option><option>Posted</option><option>Reversed</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="mb-1 block text-xs font-semibold">From</label><input wire:model.live="dateFrom" type="date" class="w-full rounded-lg border-gray-300 text-xs dark:border-gray-600 dark:bg-gray-800"></div>
                    <div><label class="mb-1 block text-xs font-semibold">To</label><input wire:model.live="dateTo" type="date" class="w-full rounded-lg border-gray-300 text-xs dark:border-gray-600 dark:bg-gray-800"></div>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <x-filament::button wire:click="resetFilters" color="gray" icon="heroicon-o-arrow-path">Reset Filters</x-filament::button>
                <x-filament::button wire:click="exportExcel" color="success" icon="heroicon-o-document-arrow-down">Export Excel</x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Delivery Report Result</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1450px] divide-y divide-gray-200 text-xs dark:divide-gray-700">
                    <thead class="bg-gray-50 uppercase tracking-wide text-gray-500 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-3 text-left">Delivery</th><th class="px-3 py-3 text-left">Date</th><th class="px-3 py-3 text-left">Status</th>
                            <th class="px-3 py-3 text-left">Customer</th><th class="px-3 py-3 text-left">PO</th><th class="px-3 py-3 text-left">Article</th>
                            <th class="px-3 py-3 text-left">Article Name</th><th class="px-3 py-3 text-left">Colour</th><th class="px-3 py-3 text-right">Size</th>
                            <th class="px-3 py-3 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->rows as $row)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="whitespace-nowrap px-3 py-3 font-semibold text-primary-700 dark:text-primary-300"><a href="{{ \App\Filament\Pages\DeliveryDetail::getUrl(['record' => $row->delivery_id]) }}">{{ $row->delivery_number }}</a></td>
                                <td class="whitespace-nowrap px-3 py-3">{{ \Carbon\Carbon::parse($row->delivery_date)->format('d M Y') }}</td>
                                <td class="px-3 py-3">{{ $row->status }}</td><td class="px-3 py-3">{{ $row->customer_name }}</td><td class="px-3 py-3">{{ $row->po_number }}</td>
                                <td class="px-3 py-3">{{ $row->article_no ?? '-' }}</td><td class="px-3 py-3">{{ $row->article_name ?? '-' }}</td><td class="px-3 py-3">{{ $row->colour_name ?? '-' }}</td>
                                <td class="px-3 py-3 text-right">{{ $row->size }}</td><td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($row->quantity) }}</td>
                                
                            </tr>
                        @empty
                            <tr><td colspan="15" class="px-4 py-12 text-center text-sm text-gray-500">No delivery report rows found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-700">{{ $this->rows->links() }}</div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
