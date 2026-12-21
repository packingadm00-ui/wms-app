<x-filament-panels::page>
    <div class="space-y-6">
       @php
            $currentReceipt = $receipt_id
                ? \App\Models\ProductionReceipt::find($receipt_id)
                : null;
        @endphp 

    {{-- Receipt Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">

            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Production Receiving
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Create production receiving batch.
                    </p>
                </div>

                <x-filament::badge color="info">
                    New Receipt
                </x-filament::badge>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Production Date --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Production Date
                    </label>

                    <input
                        type="date"
                        wire:model="production_date"
                        @disabled($currentReceipt && $currentReceipt->status !== 'Draft')
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                    />

                    @error('production_date')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Hour --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Hour Period
                    </label>

                    <input
                        type="time"
                        wire:model="hour_period"
                        @disabled($currentReceipt && $currentReceipt->status !== 'Draft')
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                    />

                    @error('hour_period')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Line --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Production Line
                    </label>

                    <input
                        type="text"
                        wire:model="line_name"
                        @disabled($currentReceipt && $currentReceipt->status !== 'Draft')
                        placeholder="Example: Line 1"
                        
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                    />

                    @error('line_name')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Lori --}}
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Lori Number
                    </label>

                    <input
                        type="text"
                        wire:model="lori_number"
                        @disabled($currentReceipt && $currentReceipt->status !== 'Draft')
                        placeholder="Example: Lori 1"
                        
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                    />

                    @error('lori_number')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Location --}}
                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">
                        Receiving Location
                    </label>

                    <select
                        wire:model="location_id"
                        @disabled($currentReceipt && $currentReceipt->status !== 'Draft')
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                    >
                        <option value="">Select Location</option>

                        @foreach ($locations as $location)
                            <option value="{{ $location['id'] }}">
                                {{ $location['label'] }}
                            </option>
                        @endforeach
                    </select>

                    @error('location_id')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="mt-6 flex items-center justify-between">

    @if ($receipt_id)

        <div>
            <p class="text-sm text-gray-500">Receipt Number</p>
            <p class="font-semibold text-success-600">
                {{ $receipt_number }}
            </p>
        </div>

       

        <div class="flex flex-wrap items-center gap-2">

            
        @if ($currentReceipt && $currentReceipt->status === 'Draft')

            <x-filament::button
                wire:click="updateReceipt"
                wire:loading.attr="disabled"
                color="success"
                icon="heroicon-o-check"
            >
                Update Receipt
            </x-filament::button>
            <x-filament::button
                wire:click="postReceipt"
                wire:confirm="Yakin ingin melakukan Post? Receipt akan dikunci dan tidak bisa diubah lagi."
                wire:loading.attr="disabled"
                color="primary"
                icon="heroicon-o-paper-airplane"
            >
                Post Receipt
            </x-filament::button>   
        @endif

        @if ($currentReceipt && in_array($currentReceipt->status, ['Draft', 'Posted']))

            <x-filament::button
                wire:click="deleteReceipt"
                wire:confirm="Yakin ingin menghapus Receipt ini beserta seluruh riwayat scanning-nya?"
                wire:loading.attr="disabled"
                color="danger"
                icon="heroicon-o-trash"
            >
                Delete
            </x-filament::button>

        @elseif ($currentReceipt && in_array($currentReceipt->status, ['Closed', 'Cancelled']))

            <x-filament::badge color="gray">
                {{ $currentReceipt->status }}
            </x-filament::badge>

        @endif


            <x-filament::button
                wire:click="newReceipt"
                wire:loading.attr="disabled"
                color="gray"
                icon="heroicon-o-plus"
            >
                New Receipt
            </x-filament::button>

        </div>

    @else

        <div></div>

        <x-filament::button
            wire:click="createReceipt"
            wire:loading.attr="disabled"
            icon="heroicon-o-plus"
        >
            Create Receipt
        </x-filament::button>

    @endif

</div>

        </div>

        {{-- Scanning Section Placeholder --}}
        @if ($receipt_id)
    <div class="mt-6 space-y-6">

        
        @if ($currentReceipt && $currentReceipt->status === 'Draft')
        {{-- PRODUCTION ITEM SCANNING --}}
        <x-filament::section>
            <x-slot name="heading">
                Production Item Scanning
            </x-slot>

            <x-slot name="description">
                Scan the barcode or type in the barcode
            </x-slot>

            <form wire:submit.prevent="scanItem" class="space-y-4">
                <div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        Item Code
                    </label>

                    <input
                        type="text"
                        wire:model="barcode"
                        wire:keydown.enter.prevent="scanItem"
                        placeholder="Scan the barcode or type in the barcode"
                        autofocus
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900"
                    >
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-filament::button type="submit" icon="heroicon-o-qr-code">
                        Scan Item (+1)
                    </x-filament::button>
                </div>
            </form>

            <div class="my-5 border-t border-gray-200 dark:border-gray-700"></div>

            <div class="space-y-3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                    Manual Input
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">
                            Quantity
                        </label>

                        <input
                            type="number"
                            min="1"
                            wire:model="manual_quantity"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900"
                        >
                    </div>

                    <div class="flex items-end">
                        <x-filament::button
                            type="button"
                            color="success"
                            icon="heroicon-o-plus"
                            wire:click="addManualItem"
                        >
                            Add Manual Item
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </x-filament::section>
        @else

    <x-filament::section>
        <div class="flex items-center gap-3">
            <x-filament::icon
                icon="heroicon-o-lock-closed"
                class="h-6 w-6 text-warning-500"
            />

            <div>
                <h3 class="font-semibold text-gray-900 dark:text-white">
                    Production Receipt Locked
                </h3>

                <p class="text-sm text-gray-500">
                    The receipt's been posted. Scanning and manual input are now locked.
                </p>
            </div>
        </div>
    </x-filament::section>

@endif

        
{{-- PRODUCTION SCANNING MATRIX --}}
<x-filament::section>
    <x-slot name="heading">
        Production Receiving Summary
    </x-slot>

    <x-slot name="description">
        Accumulation of scanning results based on Brand, Item, Colour, Article, and Size.
    </x-slot>

    @php
        $matrix = $this->getProductionMatrix();

        $sizes = range(28, 47);
    @endphp

    <div class="space-y-4">

        {{-- EXPORT BUTTON --}}
        @if ($receipt_id && count($matrix))
            <div class="flex justify-end">
                <x-filament::button
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    wire:target="exportExcel"
                    icon="heroicon-o-document-arrow-down"
                    color="success"
                >
                    Export Excel
                </x-filament::button>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-gray-100 dark:bg-gray-800">
                        <th class="border p-2">BRAND</th>
                        <th class="border p-2">ITEM</th>
                        <th class="border p-2">COLOR</th>
                        <th class="border p-2">ARTICLE</th>

                        @foreach ($sizes as $size)
                            <th class="border p-2 text-center">{{ $size }}</th>
                        @endforeach

                        <th class="border p-2 text-center">TOTAL</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($matrix as $row)
                        <tr>
                            <td class="border p-2">{{ $row['brand'] }}</td>
                            <td class="border p-2">{{ $row['item'] }}</td>
                            <td class="border p-2">{{ $row['color'] }}</td>
                            <td class="border p-2">{{ $row['article'] }}</td>

                            @foreach ($sizes as $size)
                                <td class="border p-2 text-center">
                                    {{ $row['sizes'][$size] ?? 0 }}
                                </td>
                            @endforeach

                            <td class="border p-2 text-center font-bold">
                                {{ $row['total'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + count($sizes) }}"
                                class="border p-4 text-center text-gray-500">
                                No scanning results yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if (count($matrix))
                    <tfoot>
                        <tr class="bg-gray-100 font-bold dark:bg-gray-800">
                            <td colspan="4" class="border p-2 text-right">
                                GRAND TOTAL
                            </td>

                            @foreach ($sizes as $size)
                                <td class="border p-2 text-center">
                                    {{ collect($matrix)->sum(fn ($row) => $row['sizes'][$size] ?? 0) }}
                                </td>
                            @endforeach

                            <td class="border p-2 text-center">
                                {{ collect($matrix)->sum('total') }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-filament::section>


{{-- SCAN HISTORY --}}
<x-filament::section>
    <x-slot name="heading">
        Production Scan History
    </x-slot>

    <x-slot name="description">
        Every barcode that's scanned is recorded as a transaction.
    </x-slot>

    @php
        $scanHistory = $this->getScanHistory();
    @endphp

    <div class="overflow-x-auto">
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="bg-gray-100 dark:bg-gray-800">
                    <th class="border p-2">BARCODE</th>
                    <th class="border p-2">BRAND</th>
                    <th class="border p-2">ITEM</th>
                    <th class="border p-2">COLOR</th>
                    <th class="border p-2">ARTICLE</th>
                    <th class="border p-2">SIZE</th>
                    <th class="border p-2">QTY</th>
                    <th class="border p-2">METHOD</th>
                    <th class="border p-2">INPUT BY</th>
                    <th class="border p-2">SCANNED AT</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($scanHistory as $scan)
                    <tr>
                        <td class="border p-2">{{ $scan->barcode }}</td>
                        <td class="border p-2">{{ $scan->item->article->brand->brand_name ?? '-' }}</td>
                        <td class="border p-2">{{ $scan->item->article->articleName->article_name ?? '-' }}</td>
                        <td class="border p-2">{{ $scan->item->articleColour->colour_name ?? '-' }}</td>
                        <td class="border p-2">{{ $scan->item->article->article_no ?? '-' }}</td>
                        <td class="border p-2 text-center">{{ $scan->item->size }}</td>
                        <td class="border p-2 text-center">{{ $scan->quantity }}</td>
                        <td class="border p-2">{{ $scan->input_method }}</td>
                        <td class="border p-2">{{ $scan->inputBy->name ?? '-' }}</td>
                        <td class="border p-2">
                            {{ $scan->scanned_at?->format('d/m/Y H:i:s') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="border p-4 text-center text-gray-500">
                            No scanning history yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>

    </div>
@endif

    </div>
</x-filament-panels::page>
