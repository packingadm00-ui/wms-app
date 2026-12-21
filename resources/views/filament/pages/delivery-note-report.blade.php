<x-filament-panels::page>
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-950 dark:text-white">Delivery Note Report</h2>
            <p class="mt-1 text-sm text-gray-500">Detail Surat Jalan berdasarkan Delivery Note, Delivery, PO, Article, Colour, dan Size.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Total Delivery Notes</div>
                <div class="mt-2 text-lg font-bold tabular-nums">{{ number_format($this->totals['documents']) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Total Quantity (Pairs)</div>
                <div class="mt-2 text-lg font-bold tabular-nums">{{ number_format($this->totals['quantity']) }}</div>
            </div>
        </div>

        <x-filament::section>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold">Search</label>
                    <input wire:model.live.debounce.400ms="search" type="search" placeholder="Note / Delivery / Customer / PO / Article" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Status</label>
                    <select wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All Status</option><option>Draft</option><option>Posted</option><option>Void</option>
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
            <x-slot name="heading">Delivery Note Report Result</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1550px] divide-y divide-gray-200 text-xs dark:divide-gray-700">
                    <thead class="bg-gray-50 uppercase tracking-wide text-gray-500 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-3 text-left">Note Date</th><th class="px-3 py-3 text-left">Delivery Note</th><th class="px-3 py-3 text-left">Status</th>
                            <th class="px-3 py-3 text-left">Delivery</th><th class="px-3 py-3 text-left">Customer</th><th class="px-3 py-3 text-left">Recipient</th>
                            <th class="px-3 py-3 text-left">Phone</th><th class="px-3 py-3 text-left">Delivery Address</th><th class="px-3 py-3 text-left">City</th>
                            <th class="px-3 py-3 text-left">Province</th><th class="px-3 py-3 text-left">Vehicle</th><th class="px-3 py-3 text-left">Batch</th>
                            <th class="px-3 py-3 text-left">Driver</th><th class="px-3 py-3 text-left">PO</th><th class="px-3 py-3 text-left">Article</th>
                            <th class="px-3 py-3 text-left">Article Name</th><th class="px-3 py-3 text-left">Colour</th><th class="px-3 py-3 text-right">Size</th><th class="px-3 py-3 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->rows as $row)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="whitespace-nowrap px-3 py-3">{{ \Carbon\Carbon::parse($row->note_date)->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-3 py-3 font-semibold text-primary-700 dark:text-primary-300">{{ $row->note_number }}</td>
                                <td class="px-3 py-3">{{ $row->status }}</td><td class="whitespace-nowrap px-3 py-3">{{ $row->delivery_number }}</td>
                                <td class="px-3 py-3">{{ $row->customer_name ?: ($row->master_customer_name ?? '-') }}</td><td class="px-3 py-3">{{ $row->recipient_name ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $row->recipient_phone ?? '-' }}</td><td class="px-3 py-3">{{ $row->delivery_address ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $row->delivery_city ?? '-' }}</td><td class="px-3 py-3">{{ $row->delivery_province ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $row->plate_number ?? '-' }}</td><td class="px-3 py-3">{{ $row->batch ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $row->driver_name ?? '-' }}</td><td class="px-3 py-3">{{ $row->po_number }}</td>
                                <td class="px-3 py-3">{{ $row->article_no ?? '-' }}</td><td class="px-3 py-3">{{ $row->article_name ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $row->colour_name ?? '-' }}</td><td class="px-3 py-3 text-right">{{ $row->size }}</td>
                                <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($row->quantity) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="19" class="px-4 py-12 text-center text-sm text-gray-500">No delivery note report rows found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-700">{{ $this->rows->links() }}</div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
