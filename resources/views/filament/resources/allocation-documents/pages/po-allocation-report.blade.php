<x-filament-panels::page>
    <div class="space-y-6">

        {{-- FILTER DOKUMEN --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <form wire:submit="generateReport" class="space-y-4">

                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Select Allocation Documents
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Pilih satu atau beberapa dokumen dengan status Posted.
                    </p>
                </div>

                
                <div>
                    <label class="mb-3 block text-sm font-medium">
                        Allocation Documents
                    </label>

                    <div class="divide-y divide-gray-200 overflow-hidden rounded-lg border border-gray-200 dark:divide-gray-700 dark:border-gray-700">

                        @forelse ($this->getPostedDocuments() as $document)

                            <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800">

                                <div class="flex min-w-0 items-center gap-3">

                                    <input
                                        type="checkbox"
                                        wire:model="selectedDocumentIds"
                                        value="{{ $document->id }}"
                                        class="rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-500"
                                    >

                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $document->allocation_number }}
                                        </div>

                                        <div class="text-xs text-gray-500">
                                            {{ $document->allocation_date?->format('d/m/Y') }}
                                        </div>
                                    </div>

                                </div>

                                <div class="shrink-0 text-right">

                                    @if ($document->report_generated_at)

                                        <span class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                            ✓ Generated
                                        </span>

                                    @else

                                        <span class="inline-flex items-center gap-1 rounded-full bg-warning-50 px-2.5 py-1 text-xs font-medium text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
                                            Not Generated
                                        </span>

                                    @endif

                                </div>

                            </label>

                        @empty

                            <div class="px-4 py-6 text-center text-sm text-gray-500">
                                Tidak ada Allocation Document dengan status Posted.
                            </div>

                        @endforelse

                    </div>

                    <p class="mt-2 text-xs text-gray-500">
                        Centang satu atau beberapa dokumen untuk membuat report.
                        Dokumen yang sudah Generated tetap dapat dipilih kembali.
                    </p>
                </div>


                
                <div class="flex justify-end gap-2">

                    <x-filament::button
                        type="button"
                        color="gray"
                        icon="heroicon-o-arrow-path"
                        wire:click="resetReportStatus"
                        wire:confirm="Reset status report untuk Allocation Document yang dipilih?"
                    >
                        Reset Report Status
                    </x-filament::button>

                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-document-chart-bar"
                    >
                        Generate Report
                    </x-filament::button>

                </div>

            </form>
        </div>

        {{-- HASIL REPORT --}}
        @if ($hasGenerated)

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                            PO ALLOCATION REPORT
                        </h2>

                        <p class="text-sm text-gray-500">
                            Consolidated Posted Allocation Documents
                        </p>
                    </div>
                <div class="mb-5 flex justify-end">
                    <x-filament::button
                        wire:click="exportExcel"
                        icon="heroicon-o-arrow-down-tray"
                        color="success"
                    >
                        Export Excel
                    </x-filament::button>
                </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-500">
                            Grand Total
                        </div>
                        <div class="text-2xl font-bold text-primary-600">
                            {{ number_format($grandTotal) }}
                        </div>
                    </div>
                </div>

                @foreach ($reportGroups as $group)
                    <div class="mb-8 overflow-x-auto">
                        <div class="mb-2 rounded-t-lg bg-gray-100 px-4 py-3 dark:bg-gray-800">
                            <div class="font-bold text-gray-900 dark:text-white">
                                {{ $group['brand_code'] }}
                                — {{ $group['brand_name'] }}
                            </div>
                        </div>

                        <table class="w-full min-w-max border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800">
                                    <th class="border px-2 py-2 text-left">Article</th>
                                    <th class="border px-2 py-2 text-left">No Art</th>
                                    <th class="border px-2 py-2 text-left">Colour</th>
                                    <th class="border px-2 py-2 text-left">No Order</th>

                                    @foreach ($sizes as $size)
                                        <th class="border px-2 py-2 text-center">
                                            {{ $size }}
                                        </th>
                                    @endforeach

                                    <th class="border px-2 py-2 text-center">Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($group['rows'] as $row)
                                    <tr>
                                        <td class="border px-2 py-2">
                                            {{ $row['article_name'] }}
                                        </td>

                                        <td class="border px-2 py-2 font-medium">
                                            {{ $row['article_no'] }}
                                        </td>

                                        <td class="border px-2 py-2">
                                            {{ $row['colour_name'] }}
                                        </td>

                                        <td class="border px-2 py-2">
                                            {{ $row['po_number'] }}
                                        </td>

                                        @foreach ($sizes as $size)
                                            <td class="border px-2 py-2 text-center">
                                                {{ $row['sizes'][$size] ?: '—' }}
                                            </td>
                                        @endforeach

                                        <td class="border px-2 py-2 text-center font-semibold">
                                            {{ number_format($row['total']) }}
                                        </td>
                                    </tr>
                                @endforeach

                                {{-- BRAND SUBTOTAL --}}
                                <tr class="bg-gray-100 font-bold dark:bg-gray-800">
                                    <td colspan="4" class="border px-2 py-2 text-right">
                                        SUBTOTAL {{ $group['brand_name'] }}
                                    </td>

                                    @foreach ($sizes as $size)
                                        <td class="border px-2 py-2 text-center">
                                            {{ $group['size_totals'][$size] ?: '—' }}
                                        </td>
                                    @endforeach

                                    <td class="border px-2 py-2 text-center">
                                        {{ number_format($group['total']) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endforeach

                {{-- GRAND TOTAL --}}
                <div class="flex justify-end">
                    <div class="rounded-lg bg-primary-50 px-5 py-4 dark:bg-primary-950">
                        <div class="text-sm font-medium text-gray-600 dark:text-gray-300">
                            GRAND TOTAL
                        </div>

                        <div class="text-2xl font-bold text-primary-700 dark:text-primary-300">
                            {{ number_format($grandTotal) }}
                        </div>
                    </div>
                </div>

            </div>
        @endif

    </div>
</x-filament-panels::page>
