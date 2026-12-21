<div class="space-y-6">
    <div class="rounded-xl border border-primary-200 bg-primary-50 p-4 dark:border-primary-800 dark:bg-primary-950/30">
        <div class="font-semibold text-gray-950 dark:text-white">How Priority Rules work</div>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Company Default applies to new documents. Custom Allocation tweaks the snapshot for this specific document. Changing Company Default won’t affect snapshots of documents that are already made.
        </p>
    </div>

    <section class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-950 dark:text-white">Company Default</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">The company rules that will be used as the default for new documents.</p>
            </div>
            <div class="flex gap-2">
                <x-filament::button size="sm" color="gray" icon="heroicon-o-plus" wire:click="addCompanyDefaultRule">
                    Add Stage
                </x-filament::button>
                <x-filament::button size="sm" icon="heroicon-o-check" wire:click="saveCompanyDefaultRules" wire:confirm="Save perubahan Company Default?">
                    Save Default
                </x-filament::button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700">
                        <th class="px-2 py-2 w-20">Order</th>
                        <th class="px-2 py-2">PO Category</th>
                        <th class="px-2 py-2 w-36">Target</th>
                        <th class="px-2 py-2 w-24">Active</th>
                        <th class="px-2 py-2 w-20"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companyDefaultRules as $index => $rule)
                        <tr wire:key="company-rule-{{ $index }}" class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-2 py-2">
                                <input type="number" min="1" wire:model="companyDefaultRules.{{ $index }}.priority_order"
                                    class="w-16 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            </td>
                            <td class="px-2 py-2">
                                <select wire:model="companyDefaultRules.{{ $index }}.po_category"
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    @foreach (['PROMO', 'PRE-PACK', 'UMA', 'DM-MP', 'BUFFER'] as $category)
                                        <option value="{{ $category }}">{{ $category }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2">
                                <select wire:model="companyDefaultRules.{{ $index }}.target_percentage"
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    @foreach ([50, 75, 100] as $percentage)
                                        <option value="{{ $percentage }}">{{ $percentage }}%</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2">
                                <input type="checkbox" wire:model="companyDefaultRules.{{ $index }}.is_active"
                                    class="rounded border-gray-300 text-primary-600">
                            </td>
                            <td class="px-2 py-2 text-right">
                                <x-filament::icon-button icon="heroicon-o-trash" color="danger" label="Remove stage"
                                    wire:click="removeCompanyDefaultRule({{ $index }})"
                                    wire:confirm="Remove stage ini dari Company Default?" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-2 py-5 text-center text-gray-500">Belum ada Company Default Rules.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-950 dark:text-white">Custom Allocation</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Snapshot rules for this Allocation document only.</p>
            </div>
            @if ($canEditCustomRules)
                <div class="flex flex-wrap gap-2">
                    <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-path"
                        wire:click="applyCompanyDefaultRules"
                        wire:confirm="Replace snapshot dokumen ini dengan Company Default yang aktif?">
                        Apply Company Default
                    </x-filament::button>
                    <x-filament::button size="sm" color="gray" icon="heroicon-o-plus" wire:click="addCustomPriorityRule">
                        Add Stage
                    </x-filament::button>
                    <x-filament::button size="sm" icon="heroicon-o-check" wire:click="saveCustomPriorityRules"
                        wire:confirm="Save Custom Allocation rules untuk dokumen ini?">
                        Save Custom
                    </x-filament::button>
                </div>
            @endif
        </div>

        @if (! $canEditCustomRules)
            <p class="rounded-lg bg-gray-50 p-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                Dokumen berstatus {{ $record->status }}. Snapshot Priority Rules hanya dapat dilihat dan tidak dapat diubah.
            </p>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700">
                        <th class="px-2 py-2 w-20">Order</th>
                        <th class="px-2 py-2">PO Category</th>
                        <th class="px-2 py-2 w-36">Target</th>
                        <th class="px-2 py-2 w-24">Active</th>
                        @if ($canEditCustomRules)<th class="px-2 py-2 w-20"></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customPriorityRules as $index => $rule)
                        <tr wire:key="custom-rule-{{ $index }}" class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-2 py-2">
                                @if ($canEditCustomRules)
                                    <input type="number" min="1" wire:model="customPriorityRules.{{ $index }}.priority_order"
                                        class="w-16 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                @else
                                    {{ $rule['priority_order'] }}
                                @endif
                            </td>
                            <td class="px-2 py-2">
                                @if ($canEditCustomRules)
                                    <select wire:model="customPriorityRules.{{ $index }}.po_category"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                        @foreach (['PROMO', 'PRE-PACK', 'UMA', 'DM-MP', 'BUFFER'] as $category)
                                            <option value="{{ $category }}">{{ $category }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $rule['po_category'] }}
                                @endif
                            </td>
                            <td class="px-2 py-2">
                                @if ($canEditCustomRules)
                                    <select wire:model="customPriorityRules.{{ $index }}.target_percentage"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                        @foreach ([50, 75, 100] as $percentage)
                                            <option value="{{ $percentage }}">{{ $percentage }}%</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $rule['target_percentage'] }}%
                                @endif
                            </td>
                            <td class="px-2 py-2">
                                @if ($canEditCustomRules)
                                    <input type="checkbox" wire:model="customPriorityRules.{{ $index }}.is_active"
                                        class="rounded border-gray-300 text-primary-600">
                                @else
                                    {{ $rule['is_active'] ? 'Active' : 'Inactive' }}
                                @endif
                            </td>
                            @if ($canEditCustomRules)
                                <td class="px-2 py-2 text-right">
                                    <x-filament::icon-button icon="heroicon-o-trash" color="danger" label="Remove stage"
                                        wire:click="removeCustomPriorityRule({{ $index }})"
                                        wire:confirm="Remove stage ini dari Custom Allocation?" />
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEditCustomRules ? 5 : 4 }}" class="px-2 py-5 text-center text-gray-500">Belum ada snapshot rules. Klik Apply Company Default untuk memulai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
