<x-filament-panels::page>
    <div class="space-y-5">

        {{-- Header --}}
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                Monthly Closing
            </h2>

            <p class="text-sm text-gray-500">
                Penguncian transaksi Surat Jalan berdasarkan periode bulanan.
            </p>
        </div>

        {{-- Closing Form --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold">
                Close Monthly Period
            </h3>

            <div class="grid gap-4 sm:grid-cols-2">

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Month
                    </label>

                    <select
                        wire:model="periodMonth"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"
                    >
                        @foreach(range(1, 12) as $month)
                            <option value="{{ $month }}">
                                {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>

                    @error('periodMonth')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Year
                    </label>

                    <input
                        type="number"
                        wire:model="periodYear"
                        min="2000"
                        max="9999"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"
                    >

                    @error('periodYear')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">
                        Notes
                    </label>

                    <textarea
                        wire:model="notes"
                        rows="3"
                        placeholder="Catatan closing (optional)..."
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"
                    ></textarea>

                    @error('notes')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="mt-5 flex justify-end">
                <x-filament::button
                    color="danger"
                    icon="heroicon-o-lock-closed"
                    wire:click="closePeriod"
                    wire:confirm="Yakin ingin menutup periode ini? Setelah ditutup, transaksi Surat Jalan pada periode tersebut tidak dapat diubah."
                >
                    Close Period
                </x-filament::button>
            </div>
        </div>

        {{-- Period History --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">

            <div class="border-b border-gray-200 p-4 dark:border-gray-700">
                <h3 class="font-semibold">
                    Closing History
                </h3>

                <p class="text-xs text-gray-500">
                    Riwayat periode yang sudah pernah dibuat.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left dark:bg-gray-800">
                        <tr>
                            <th class="p-3">Period</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Closed By</th>
                            <th class="p-3">Closed At</th>
                            <th class="p-3">Notes</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($this->rows as $row)
                            <tr class="border-t border-gray-100 dark:border-gray-800">
                                <td class="p-3 font-semibold">
                                    {{ sprintf('%02d/%d', $row->period_month, $row->period_year) }}
                                </td>

                                <td class="p-3">
                                    @if($row->status === 'Closed')
                                        <span class="rounded-full bg-success-50 px-2 py-1 text-xs font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                            Closed
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                            Open
                                        </span>
                                    @endif
                                </td>

                                <td class="p-3">
                                    {{ $row->closedBy?->name ?? '-' }}
                                </td>

                                <td class="p-3">
                                    {{ $row->closed_at?->format('d M Y H:i') ?? '-' }}
                                </td>

                                <td class="p-3">
                                    {{ $row->notes ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-500">
                                    Belum ada riwayat Monthly Closing.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $this->rows->links() }}
            </div>

        </div>

    </div>
</x-filament-panels::page>
