<x-filament-panels::page>
    <div class="space-y-6">

        {{-- UPLOAD SECTION --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">

            <div class="mb-5 flex items-center gap-3">
                <x-heroicon-o-document-arrow-up class="h-9 w-9 text-primary-600" />

                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        Upload Article Names
                    </h2>
                    <p class="text-sm text-gray-500">
                        Upload Excel file to preview Article Names data.
                    </p>
                </div>
            </div>

            <form wire:submit="previewImport" class="space-y-4">

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Select Excel File
                    </label>

                    <input
                        type="file"
                        wire:model="file"
                        accept=".xlsx,.xls,.csv"
                        class="block w-full rounded-lg border border-gray-300 p-3 text-sm dark:border-gray-700"
                    />

                    @error('file')
                        <p class="mt-2 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div wire:loading wire:target="file" class="text-sm text-primary-600">
                    Uploading file...
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-eye"
                        wire:loading.attr="disabled"
                        wire:target="previewImport"
                    >
                        Preview Data
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="gray"
                        icon="heroicon-o-arrow-path"
                        wire:click="resetImport"
                    >
                        Reset
                    </x-filament::button>
                </div>

            </form>
        </div>

        {{-- PREVIEW RESULTS --}}
        @if ($hasPreview)

            {{-- SUMMARY CARDS --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Valid Rows</p>
                    <p class="mt-2 text-2xl font-bold text-success-600">
                        {{ count($previewRows) }}
                    </p>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Existing Data</p>
                    <p class="mt-2 text-2xl font-bold text-warning-600">
                        {{ count(array_filter($previewRows, fn ($row) => $row['exists'])) }}
                    </p>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <p class="text-sm text-gray-500">Invalid / Duplicate Rows</p>
                    <p class="mt-2 text-2xl font-bold text-danger-600">
                        {{ count($previewErrors) }}
                    </p>
                </div>

            </div>

            {{-- VALID DATA TABLE --}}
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">

                <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                    <h3 class="font-semibold">Preview Data</h3>
                    <p class="text-sm text-gray-500">
                        Data yang berhasil melewati validasi.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="p-3 text-left">Excel Row</th>
                                <th class="p-3 text-left">Article Name</th>
                                <th class="p-3 text-left">Month</th>
                                <th class="p-3 text-left">Year</th>
                                <th class="p-3 text-left">Description</th>
                                <th class="p-3 text-left">Active</th>
                                <th class="p-3 text-left">Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($previewRows as $row)
                                <tr class="border-t border-gray-100 dark:border-gray-800">
                                    <td class="p-3">{{ $row['row'] }}</td>
                                    <td class="p-3 font-medium">{{ $row['article_name'] }}</td>
                                    <td class="p-3">{{ $row['first_registration_month'] }}</td>
                                    <td class="p-3">{{ $row['first_registration_year'] }}</td>
                                    <td class="p-3">{{ $row['description'] }}</td>
                                    <td class="p-3">{{ $row['is_active'] ? 'Yes' : 'No' }}</td>
                                    <td class="p-3">
                                        @if ($row['exists'])
                                            <span class="font-medium text-warning-600">
                                                Existing
                                            </span>
                                        @else
                                            <span class="font-medium text-success-600">
                                                New
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-5 text-center text-gray-500">
                                        No valid data found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ERROR TABLE --}}
            @if (count($previewErrors))
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">

                    <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                        <h3 class="font-semibold text-danger-600">
                            Invalid / Duplicate Data
                        </h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="p-3 text-left">Excel Row</th>
                                    <th class="p-3 text-left">Article Name</th>
                                    <th class="p-3 text-left">Error Message</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($previewErrors as $error)
                                    <tr class="border-t border-gray-100 dark:border-gray-800">
                                        <td class="p-3">{{ $error['row'] }}</td>
                                        <td class="p-3">{{ $error['article_name'] ?: '-' }}</td>
                                        <td class="p-3 text-danger-600">
                                            {{ implode(', ', $error['messages']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- DUPLICATE HANDLING AND CONFIRM --}}
            @if (! $hasImported)

                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">

                    <h3 class="font-semibold text-gray-950 dark:text-white">
                        Duplicate Handling
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Choose how to handle Article Names that already exist.
                    </p>

                    <div class="mt-4 space-y-3">

                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="radio"
                                wire:model="duplicateHandling"
                                value="skip"
                                class="mt-1"
                            />

                            <span>
                                <span class="block font-medium">Skip Existing</span>
                                <span class="text-sm text-gray-500">
                                    Existing Article Names will not be changed.
                                </span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="radio"
                                wire:model="duplicateHandling"
                                value="update"
                                class="mt-1"
                            />

                            <span>
                                <span class="block font-medium">Update Existing</span>
                                <span class="text-sm text-gray-500">
                                    Update month, year, description, and active status.
                                </span>
                            </span>
                        </label>

                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">

                    <div>
                        <h3 class="font-semibold">
                            Ready to Import?
                        </h3>
                        <p class="text-sm text-gray-500">
                            Please review the preview before saving data.
                        </p>
                    </div>

                    <x-filament::button
                        color="success"
                        icon="heroicon-o-check-circle"
                        wire:click="confirmImport"
                        wire:confirm="Are you sure you want to import these Article Names?"
                        wire:loading.attr="disabled"
                        wire:target="confirmImport"
                    >
                        Confirm Import
                    </x-filament::button>

                </div>

                <div class="rounded-lg bg-primary-50 p-4 text-sm text-primary-800 dark:bg-primary-950 dark:text-primary-200">
                    Preview only. No data has been saved or updated in the database.
                </div>

            @endif

            {{-- IMPORT RESULTS --}}
            @if ($hasImported)

                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">

                    <div class="mb-5 flex items-center gap-3">
                        <x-heroicon-o-check-circle class="h-8 w-8 text-success-600" />

                        <div>
                            <h3 class="text-lg font-semibold">
                                Import Completed
                            </h3>
                            <p class="text-sm text-gray-500">
                                Import process summary.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">

                        @foreach ([
                            'Inserted' => 'inserted',
                            'Updated' => 'updated',
                            'Skipped' => 'skipped',
                            'Failed' => 'failed',
                        ] as $label => $key)

                            <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-800">
                                <p class="text-sm text-gray-500">{{ $label }}</p>
                                <p class="mt-2 text-2xl font-bold">
                                    {{ $importResults[$key] ?? 0 }}
                                </p>
                            </div>

                        @endforeach

                    </div>

                </div>

            @endif

        @endif

    </div>
</x-filament-panels::page>
