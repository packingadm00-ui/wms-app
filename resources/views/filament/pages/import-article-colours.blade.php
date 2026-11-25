
<x-filament-panels::page>
    <div class="space-y-6">

        {{-- UPLOAD EXCEL --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                Upload Article Colours Excel
            </h2>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Upload file Excel menggunakan template Article Colours.
            </p>

            <div class="mt-5 space-y-4">
                <div>
                    <input
                        type="file"
                        wire:model="file"
                        accept=".xlsx,.xls,.csv"
                        class="block w-full text-sm text-gray-700 dark:text-gray-300"
                    >

                    @error('file')
                        <p class="mt-2 text-sm text-danger-600">{{ $message }}</p>
                    @enderror

                    <div wire:loading wire:target="file" class="mt-2 text-sm text-primary-600">
                        Mengunggah file...
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-filament::button
                        wire:click="previewImport"
                        wire:loading.attr="disabled"
                        wire:target="previewImport"
                        icon="heroicon-o-eye"
                    >
                        Preview Import
                    </x-filament::button>

                    <x-filament::button
                        color="gray"
                        wire:click="resetImport"
                        icon="heroicon-o-arrow-path"
                    >
                        Reset
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- PREVIEW --}}
        @if ($hasPreview)

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Import Preview
                </h2>

                {{-- SUMMARY --}}
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">

                    <div class="rounded-lg bg-success-50 p-4 dark:bg-success-950">
                        <p class="text-sm text-success-700 dark:text-success-300">
                            Valid Rows
                        </p>
                        <p class="mt-1 text-2xl font-bold text-success-700 dark:text-success-300">
                            {{ count($previewRows) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-warning-50 p-4 dark:bg-warning-950">
                        <p class="text-sm text-warning-700 dark:text-warning-300">
                            Existing Colours
                        </p>
                        <p class="mt-1 text-2xl font-bold text-warning-700 dark:text-warning-300">
                            {{ collect($previewRows)->where('exists', true)->count() }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-danger-50 p-4 dark:bg-danger-950">
                        <p class="text-sm text-danger-700 dark:text-danger-300">
                            Invalid Rows
                        </p>
                        <p class="mt-1 text-2xl font-bold text-danger-700 dark:text-danger-300">
                            {{ count($previewErrors) }}
                        </p>
                    </div>

                </div>
                

                {{-- IMPORT RESULT --}}
                @if ($importCompleted)
                    <div class="mb-6 rounded-xl border border-success-300 bg-success-50 p-6 dark:border-success-800 dark:bg-success-950">
                        <h2 class="text-lg font-semibold text-success-800 dark:text-success-300">
                            Import Article Colours Selesai
                        </h2>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-lg bg-white p-4 dark:bg-gray-900">
                            <p class="text-sm text-gray-500">Inserted</p>
                            <p class="mt-1 text-2xl font-bold text-success-600">
                                {{ $importResults['inserted'] ?? 0 }}
                            </p>
                    </div>

                    <div class="rounded-lg bg-white p-4 dark:bg-gray-900">
                        <p class="text-sm text-gray-500">Updated</p>
                        <p class="mt-1 text-2xl font-bold text-primary-600">
                            {{ $importResults['updated'] ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-white p-4 dark:bg-gray-900">
                        <p class="text-sm text-gray-500">Skipped</p>
                        <p class="mt-1 text-2xl font-bold text-warning-600">
                            {{ $importResults['skipped'] ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-white p-4 dark:bg-gray-900">
                        <p class="text-sm text-gray-500">Failed</p>
                        <p class="mt-1 text-2xl font-bold text-danger-600">
                            {{ $importResults['failed'] ?? 0 }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- DUPLICATE HANDLING --}}
        <div class="mt-6 rounded-lg border border-gray-200 p-4 dark:border-gray-700">
            <h3 class="font-semibold text-gray-900 dark:text-white">
                Duplicate Handling
            </h3>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Tentukan tindakan untuk kombinasi Article Name dan Colour Code yang sudah terdaftar.
            </p>

            <div class="mt-4 space-y-3">
                <label class="flex items-start gap-3">
                    <input
                        type="radio"
                        wire:model="duplicateHandling"
                        value="skip"
                        class="mt-1"
                    >
                    <span>
                        <span class="font-medium text-gray-900 dark:text-white">
                            Skip Existing
                        </span>
                        <span class="block text-sm text-gray-500 dark:text-gray-400">
                            Data warna yang sudah ada tidak diperbarui.
                        </span>
                    </span>
                </label>

                <label class="flex items-start gap-3">
                    <input
                        type="radio"
                        wire:model="duplicateHandling"
                        value="update"
                        class="mt-1"
                    >
                    <span>
                        <span class="font-medium text-gray-900 dark:text-white">
                            Update Existing
                        </span>
                        <span class="block text-sm text-gray-500 dark:text-gray-400">
                            Memperbarui Colour Name dan Is Active. Article Name dan Colour Code tetap.
                        </span>
                    </span>
                </label>
            </div>
        </div>

                {{-- VALID DATA --}}
                <div class="mt-6">
                    <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">
                        Valid Data
                    </h3>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-3 text-left">Row</th>
                                    <th class="px-3 py-3 text-left">Article Name</th>
                                    <th class="px-3 py-3 text-left">Colour Name</th>
                                    <th class="px-3 py-3 text-left">Colour Code</th>
                                    <th class="px-3 py-3 text-left">Active</th>
                                    <th class="px-3 py-3 text-left">Status</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($previewRows as $row)
                                    <tr>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            {{ $row['row'] }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3">
                                            {{ $row['article_name'] }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3">
                                            {{ $row['colour_name'] }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3 font-medium">
                                            {{ $row['colour_code'] }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3">
                                            {{ $row['is_active'] ? 'Yes' : 'No' }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3">
                                            @if ($row['exists'])
                                                <span class="rounded-full bg-warning-100 px-2 py-1 text-xs font-medium text-warning-700 dark:bg-warning-900 dark:text-warning-300">
                                                    Existing
                                                </span>
                                            @else
                                                <span class="rounded-full bg-success-100 px-2 py-1 text-xs font-medium text-success-700 dark:bg-success-900 dark:text-success-300">
                                                    New
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-6 text-center text-gray-500">
                                            Tidak ada data valid untuk diimport.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- INVALID DATA --}}
                @if (count($previewErrors))
                    <div class="mt-6">
                        <h3 class="mb-3 font-semibold text-danger-600">
                            Invalid Data
                        </h3>

                        <div class="overflow-x-auto rounded-lg border border-danger-200 dark:border-danger-800">
                            <table class="w-full text-sm">
                                <thead class="bg-danger-50 dark:bg-danger-950">
                                    <tr>
                                        <th class="px-3 py-3 text-left">Excel Row</th>
                                        <th class="px-3 py-3 text-left">Article Name</th>
                                        <th class="px-3 py-3 text-left">Colour Code</th>
                                        <th class="px-3 py-3 text-left">Error</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($previewErrors as $error)
                                        <tr>
                                            <td class="px-3 py-3">{{ $error['row'] }}</td>
                                            <td class="px-3 py-3">{{ $error['article_name'] }}</td>
                                            <td class="px-3 py-3">{{ $error['colour_code'] }}</td>
                                            <td class="px-3 py-3">
                                                @foreach ($error['messages'] as $message)
                                                    <p class="text-danger-600">{{ $message }}</p>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="mt-6 rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    Preview ini belum menyimpan data ke database. Periksa seluruh data sebelum melanjutkan.
                </div>
                
                {{-- CONFIRM BUTTON --}}
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Data invalid akan dilewati dan dihitung sebagai Failed.
                    </p>

                    <x-filament::button
                        color="success"
                        icon="heroicon-o-check-circle"
                        wire:click="confirmImport"
                        wire:confirm="Apakah Anda yakin ingin melakukan import Article Colours?"
                        wire:loading.attr="disabled"
                        wire:target="confirmImport"
                        :disabled="count($previewRows) === 0"
                    >
                        Confirm Import
                    </x-filament::button>
                </div>

                <div wire:loading wire:target="confirmImport" class="mt-3 text-right text-sm text-primary-600">
                    Sedang memproses import...
                </div>

            </div>
        @endif

    </div>
</x-filament-panels::page>
