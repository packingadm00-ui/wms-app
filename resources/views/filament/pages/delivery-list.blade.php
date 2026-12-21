<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-gray">Delivery</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage delivery documents sourced from Release Inspection stock.</p>
            </div>
            <a href="{{ \App\Filament\Pages\NewDelivery::getUrl() }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-gray shadow-sm hover:bg-primary-500">
                <x-heroicon-m-plus class="h-4 w-4" /> New Delivery
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach ([['Total Documents', $this->summary['total'], 'heroicon-o-document-text'], ['Draft', $this->summary['draft'], 'heroicon-o-pencil-square'], ['Posted', $this->summary['posted'], 'heroicon-o-check-circle'], ['Posted Quantity', number_format($this->summary['quantity']), 'heroicon-o-cube']] as $card)
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                        <span>{{ $card[0] }}</span>
                        <x-dynamic-component :component="$card[2]" class="h-5 w-5" />
                    </div>
                    <div class="mt-2 text-2xl font-bold tabular-nums text-gray-950 dark:text-gray">{{ $card[1] }}</div>
                </div>
            @endforeach
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Search</label>
                    <input wire:model.live.debounce.400ms="search" type="search" placeholder="Delivery No. / PO / Article / Customer" class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Status</label>
                    <select wire:model.live="statusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
                        <option value="">All Status</option><option>Draft</option><option>Posted</option><option>Reversed</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Date From</label>
                    <input wire:model.live="dateFrom" type="date" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Date To</label>
                    <input wire:model.live="dateTo" type="date" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray">
                </div>
            </div>
            <div class="mt-3 flex justify-end"><button wire:click="resetFilters" class="text-xs font-semibold text-primary-600 hover:text-primary-500">Reset Filters</button></div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        <tr><th class="px-4 py-3 text-left">Delivery No.</th><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-left">Customer</th><th class="px-4 py-3 text-right">PO</th><th class="px-4 py-3 text-right">Article / Item</th><th class="px-4 py-3 text-right">Qty (Pairs)</th><th class="px-4 py-3 text-right">Amount HPP</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->documents as $document)
                            @php
                                $poCount = $document->details->map(fn ($d) => $d->purchaseOrderDetail?->purchase_order_id)->filter()->unique()->count();
                                $articleCount = $document->details->map(fn ($d) => $d->item?->article_id)->filter()->unique()->count();
                                $amountHpp = $document->details->sum(fn ($d) => (float) $d->quantity * (float) $d->hpp);
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-primary-700 dark:text-primary-400">{{ $document->delivery_number }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">{{ $document->delivery_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-gray-800 dark:text-gray-200">{{ $document->customer?->customer_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $poCount }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $articleCount }} / {{ $document->details->count() }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ number_format($document->details->sum('quantity')) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">Rp {{ number_format($amountHpp, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-center"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-800' => $document->status === 'Draft', 'bg-emerald-100 text-emerald-800' => $document->status === 'Posted', 'bg-gray-100 text-gray-700' => $document->status === 'Reversed'])>{{ $document->status }}</span></td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ \App\Filament\Pages\DeliveryDetail::getUrl(['record' => $document->id]) }}" class="font-semibold text-primary-600 hover:text-primary-500">View Detail →</a>
                                        @if (in_array($document->status, ['Draft', 'Posted'], true))
                                            <button type="button" wire:click="openDeleteDocumentModal({{ $document->id }})" class="font-semibold text-danger-600 hover:text-danger-500">Delete</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-12 text-center text-sm text-gray-500">No Delivery documents found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">{{ $this->documents->links() }}</div>
        </div>

        @if ($deleteDocumentId)
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-delivery-title"
                style="position: fixed; inset: 0; z-index: 999999; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(17, 24, 39, 0.60);"
            >
                <div style="width: 100%; max-width: 32rem; padding: 1.5rem; border-radius: 0.75rem; background: white; color: #111827; box-shadow: 0 20px 25px -5px rgba(0,0,0,.2);">
                    <div>
                        <h3 id="delete-delivery-title" style="font-size: 1.125rem; font-weight: 600;">Delete Delivery {{ $deleteDocumentNumber }}?</h3>
                        @if ($deleteDocumentStatus === 'Draft')
                            <p style="margin-top: .5rem; font-size: .875rem; color: #4b5563;">Dokumen Draft dan seluruh detailnya akan dihapus permanen. Stock Ledger tidak akan berubah.</p>
                        @else
                            <p style="margin-top: .5rem; font-size: .875rem; color: #4b5563;">Dokumen Posted akan diproses melalui Reverse. Dokumen tidak dihapus dan akan tetap tersimpan dengan status Reversed. Stok akan dikembalikan melalui Stock Ledger.</p>
                            <div style="margin-top: 1rem;">
                                <label style="display: block; margin-bottom: .25rem; font-size: .875rem; font-weight: 500;">Alasan Reverse</label>
                                <textarea wire:model="deleteReason" rows="3" style="display: block; width: 100%; border: 1px solid #d1d5db; border-radius: .5rem; padding: .5rem; font-size: .875rem;" placeholder="Masukkan alasan reversal..."></textarea>
                                @error('reason') <p style="margin-top: .25rem; color: #dc2626; font-size: .875rem;">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1.5rem;">
                        <button type="button" wire:click="cancelDeleteDocument" style="border: 1px solid #d1d5db; border-radius: .5rem; padding: .5rem 1rem; font-size: .875rem; font-weight: 600; cursor: pointer;">Cancel</button>
                        <button type="button" wire:click="deleteDocument" wire:loading.attr="disabled" style="border: 0; border-radius: .5rem; background: #dc2626; color: white; padding: .5rem 1rem; font-size: .875rem; font-weight: 600; cursor: pointer;">{{ $deleteDocumentStatus === 'Posted' ? 'Reverse & Keep as Reversed' : 'Delete Draft' }}</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
