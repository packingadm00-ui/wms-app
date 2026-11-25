<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Upload File --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                Import Purchase Orders
            </h2>

            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Upload file Excel dengan sheet PO Header dan PO Details.
            </p>

            <div class="mt-5 space-y-3">
                <input
                    type="file"
                    wire:model="file"
                    accept=".xlsx,.xls"
                    class="block w-full text-sm text-gray-700
                    file:mr-4 file:rounded-lg file:border-0
                    file:bg-primary-600 file:px-4 file:py-2
                    file:text-sm file:font-medium file:text-white"
                />

                @error('file')
                    <p class="text-sm text-danger-600">{{ $message }}</p>
                @enderror

                <div wire:loading wire:target="file" class="text-sm text-primary-600">
                    Uploading file...
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-filament::button
                        wire:click="previewImport"
                        wire:loading.attr="disabled"
                        wire:target="previewImport"
                        icon="heroicon-o-eye"
                    >
                        Preview Data
                    </x-filament::button>

                    <div wire:loading wire:target="previewImport" class="text-sm text-gray-500">
                        Membaca dan memvalidasi Excel...
                    </div>
                </div>
            </div>
        </div>

        {{-- Instructions --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="font-semibold text-gray-900 dark:text-white">
                Import Instructions
            </h3>

            <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-gray-600 dark:text-gray-400">
                <li>File harus memiliki sheet PO Header dan PO Details.</li>
                <li>Gunakan format template Purchase Order.</li>
                <li>Customer, Address, Article, Colour, dan Item harus tersedia di Master Data.</li>
                <li>Quantity harus berupa angka lebih dari nol.</li>
                <li>Periksa hasil validasi sebelum melakukan import.</li>
            </ul>
        </div>

        {{-- Preview Results --}}
        @if ($hasPreview)

            {{-- Summary --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Valid PO Header</p>
                    <p class="mt-2 text-2xl font-bold text-success-600">
                        {{ count($previewHeaders) }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Valid PO Details</p>
                    <p class="mt-2 text-2xl font-bold text-primary-600">
                        {{ count($previewDetails) }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Validation Errors</p>
                    <p class="mt-2 text-2xl font-bold text-danger-600">
                        {{ count($previewErrors) }}
                    </p>
                </div>
            </div>

            {{-- Header Preview --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-900 dark:text-white">
                        PO Header Preview
                    </h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="p-3">PO Number</th>
                                <th class="p-3">Customer Code</th>
                                <th class="p-3">Address</th>
                                <th class="p-3">Order Period</th>
                                <th class="p-3">PO Date</th>
                                <th class="p-3">ETD</th>
                                <th class="p-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($previewHeaders as $header)
                                <tr class="border-t border-gray-100 dark:border-gray-800">
                                    <td class="p-3">{{ $header['po_number'] ?? '-' }}</td>
                                    <td class="p-3">{{ $header['customer_code'] ?? '-' }}</td>
                                    <td class="p-3">{{ $header['address_name'] ?? '-' }}</td>
                                    <td class="p-3">
                                        {{ $header['order_month'] ?? '-' }}
                                        {{ $header['order_year'] ?? '' }}
                                    </td>
                                    <td class="p-3">{{ $header['po_date'] ?? '-' }}</td>
                                    <td class="p-3">{{ $header['etd'] ?? '-' }}</td>
                                    <td class="p-3">{{ $header['status'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-4 text-center text-gray-500">
                                        Tidak ada PO Header valid.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Details Preview --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-900 dark:text-white">
                        PO Details Preview
                    </h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="p-3">PO Number</th>
                                <th class="p-3">Article No</th>
                                <th class="p-3">Article Name</th>
                                <th class="p-3">Colour</th>
                                <th class="p-3">Size</th>
                                <th class="p-3 text-right">Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($previewDetails as $detail)
                                <tr class="border-t border-gray-100 dark:border-gray-800">
                                    <td class="p-3">{{ $detail['po_number'] ?? '-' }}</td>
                                    <td class="p-3">{{ $detail['article_no'] ?? '-' }}</td>
                                    <td class="p-3">{{ $detail['article_name'] ?? '-' }}</td>
                                    <td class="p-3">
                                        {{ $detail['colour_code'] ?? '-' }}
                                    </td>
                                    <td class="p-3">{{ $detail['size'] ?? '-' }}</td>
                                    <td class="p-3 text-right">
                                        {{ number_format((int) ($detail['quantity'] ?? 0)) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-4 text-center text-gray-500">
                                        Tidak ada PO Details valid.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Validation Errors --}}
            @if (count($previewErrors) > 0)
                <div class="overflow-hidden rounded-xl border border-danger-300 bg-white dark:border-danger-800 dark:bg-gray-900">
                    <div class="border-b border-danger-200 p-5 dark:border-danger-800">
                        <h3 class="font-semibold text-danger-600">
                            Validation Errors
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Perbaiki kesalahan berikut pada file Excel sebelum import.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-danger-50 dark:bg-danger-950">
                                <tr>
                                    <th class="p-3">Sheet</th>
                                    <th class="p-3">Row</th>
                                    <th class="p-3">Reference</th>
                                    <th class="p-3">Error Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($previewErrors as $error)
                                    <tr class="border-t border-gray-100 dark:border-gray-800">
                                        <td class="p-3">{{ $error['sheet'] ?? '-' }}</td>
                                        <td class="p-3">{{ $error['row'] ?? '-' }}</td>
                                        <td class="p-3">{{ $error['reference'] ?? '-' }}</td>
                                        <td class="p-3 text-danger-600">
                                            {{ $error['message'] ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Duplicate Handling --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="font-semibold text-gray-900 dark:text-white">
                    Existing PO Handling
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Pilih tindakan jika PO Number sudah ada di database.
                </p>

                <div class="mt-4">
                    <select
                        wire:model="duplicateHandling"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800"
                    >
                        <option value="skip">Skip Existing</option>
                        <option value="update">Update Existing (Merge)</option>
                    </select>
                </div>
            </div>
            
            {{-- Confirm Import --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">

                @if (count($previewErrors) > 0)
                    <div class="mb-4 rounded-lg bg-warning-50 p-4 text-sm text-warning-700 dark:bg-warning-950 dark:text-warning-300">
                        Terdapat {{ count($previewErrors) }} validation errors.
                        Hanya data yang valid yang akan diproses.
                        Periksa kembali data sebelum melanjutkan.
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white">
                            Ready to Import?
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Pastikan data Preview sudah benar sebelum melanjutkan.
                        </p>
                    </div>

                    <x-filament::button
                        wire:click="confirmImport"
                        wire:confirm="Apakah kamu yakin ingin menyimpan data Purchase Order ke database?"
                        wire:loading.attr="disabled"
                        wire:target="confirmImport"
                        icon="heroicon-o-check-circle"
                        color="success"
                    >
                        Confirm Import
                    </x-filament::button>
                </div>

                <div wire:loading wire:target="confirmImport" class="mt-3 text-sm text-primary-600">
                    Sedang menyimpan Purchase Order...
                </div>
            </div>

            {{-- Import Results --}}
            @if ($importCompleted)
                <div class="rounded-xl border border-success-300 bg-white p-5 dark:border-success-800 dark:bg-gray-900">
                    <h3 class="text-lg font-semibold text-success-600">
                        Import Completed
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Hasil proses import Purchase Order.
                    </p>

                    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">

                        <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                            <h4 class="font-semibold">PO Header</h4>

                            <div class="mt-3 space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span>Inserted</span>
                                    <strong>{{ $results['headers_inserted'] ?? 0 }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span>Updated</span>
                                    <strong>{{ $results['headers_updated'] ?? 0 }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span>Skipped</span>
                                    <strong>{{ $results['headers_skipped'] ?? 0 }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                            <h4 class="font-semibold">PO Details</h4>

                            <div class="mt-3 space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span>Inserted</span>
                                    <strong>{{ $results['details_inserted'] ?? 0 }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span>Updated</span>
                                    <strong>{{ $results['details_updated'] ?? 0 }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span>Skipped</span>
                                    <strong>{{ $results['details_skipped'] ?? 0 }}</strong>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="mt-4 rounded-lg bg-danger-50 p-4 text-sm text-danger-700 dark:bg-danger-950 dark:text-danger-300">
                        Failed validation rows:
                        <strong>{{ $results['failed'] ?? 0 }}</strong>
                    </div>
                </div>
            @endif

        @endif

    </div>
</x-filament-panels::page>
