<x-filament-panels::page>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="text-xl font-bold text-gray-900 dark:text-gray">Delivery Note</h2><p class="text-sm text-gray-500">Dokumen pengiriman yang dibuat dari Delivery Posted.</p></div>
            <a href="{{ \App\Filament\Pages\NewDeliveryNote::getUrl() }}" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-gray">+ Create Delivery Note</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border p-4 dark:border-gray-700"><div class="text-xs text-gray-500">Total Dokumen</div><div class="text-2xl font-bold">{{ \App\Models\DeliveryNote::count() }}</div></div>
            <div class="rounded-xl border p-4 dark:border-gray-700"><div class="text-xs text-gray-500">Draft</div><div class="text-2xl font-bold">{{ \App\Models\DeliveryNote::where('status','Draft')->count() }}</div></div>
            <div class="rounded-xl border p-4 dark:border-gray-700"><div class="text-xs text-gray-500">Posted</div><div class="text-2xl font-bold">{{ \App\Models\DeliveryNote::where('status','Posted')->count() }}</div></div>
        </div>
        <div class="flex flex-wrap gap-2">
            <input wire:model.live.debounce.400ms="search" placeholder="Cari SJ / Delivery / Customer..." class="min-w-64 flex-1 rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">All Status</option><option>Draft</option><option>Posted</option><option>Void</option></select>
        </div>
        <div class="overflow-x-auto rounded-xl border dark:border-gray-700">
            <table class="w-full text-sm"><thead class="bg-gray-50 text-left dark:bg-gray-800"><tr><th class="p-3">Delivery Note</th><th class="p-3">Tanggal</th><th class="p-3">Delivery</th><th class="p-3">Customer</th><th class="p-3 text-right">Qty</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead><tbody>
            @forelse($this->rows as $row)
                <tr class="border-t dark:border-gray-800"><td class="p-3 font-semibold">{{ $row->note_number }}</td><td class="p-3">{{ $row->note_date->format('d M Y') }}</td><td class="p-3">{{ $row->delivery?->delivery_number }}</td><td class="p-3">{{ $row->customer?->customer_name }}</td><td class="p-3 text-right">{{ number_format($row->total_quantity) }}</td><td class="p-3">{{ $row->status }}</td><td class="p-3 text-right"><a class="text-primary-600" href="{{ \App\Filament\Pages\DeliveryNoteDetail::getUrl(['record'=>$row->id]) }}">Detail →</a></td></tr>
            @empty<tr><td colspan="7" class="p-8 text-center text-gray-500">Belum ada Delivery Note.</td></tr>@endforelse
            </tbody></table>
        </div>
        {{ $this->rows->links() }}
    </div>
</x-filament-panels::page>
