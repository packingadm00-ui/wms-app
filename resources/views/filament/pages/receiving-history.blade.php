
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Production Receiving History
        </x-slot>

        <x-slot name="description">
            Riwayat seluruh Production Receipt yang pernah dibuat.
        </x-slot>

        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
