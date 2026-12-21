
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Production Receiving History
        </x-slot>

        <x-slot name="description">
            History of all Production Receipts that have ever been made.
        </x-slot>

        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
