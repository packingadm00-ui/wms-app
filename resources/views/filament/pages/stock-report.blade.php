<x-filament-panels::page>
    @php
        $groups = [
            [
                'title' => 'Stock Analysis',
                'icon' => 'heroicon-o-chart-bar',
                'reports' => [
                    ['Stock Movement Report', \App\Filament\Pages\StockMovementReport::getUrl()],
                    ['Stock Comparison Report', \App\Filament\Pages\StockReports\StockComparisonReport::getUrl()],
                    ['Stock Aging Report', \App\Filament\Pages\StockReports\StockAgingReport::getUrl()],
                ],
            ],
            [
                'title' => 'Stock Availability',
                'icon' => 'heroicon-o-clipboard-document-check',
                'reports' => [
                    ['Stock Availability Report', \App\Filament\Pages\StockReports\StockAvailabilityReport::getUrl()],
                    ['Stock Fulfillment Report', \App\Filament\Pages\StockReports\StockFulfillmentReport::getUrl()],
                    ['Stock Shortage Report', \App\Filament\Pages\StockReports\StockShortageReport::getUrl()],
                ],
            ],
            [
                'title' => 'Stock Quality',
                'icon' => 'heroicon-o-shield-check',
                'reports' => [
                    ['Stock Inspection Report', \App\Filament\Pages\StockReports\StockInspectionReport::getUrl()],
                    ['Repair Stock Report', \App\Filament\Pages\StockReports\RepairStockReport::getUrl()],
                    ['Stock Discrepancy Report', \App\Filament\Pages\StockReports\StockDiscrepancyReport::getUrl()],
                ],
            ],
            [
                'title' => 'Stock Distribution',
                'icon' => 'heroicon-o-building-office-2',
                'reports' => [
                    ['Stock by Location Report', \App\Filament\Pages\StockReports\StockByLocationReport::getUrl()],
                    ['Stock by Article Report', \App\Filament\Pages\StockReports\StockByArticleReport::getUrl()],
                    ['Stock by PO Report', \App\Filament\Pages\StockReports\StockByPoReport::getUrl()],
                ],
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach ($groups as $group)
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center gap-3">
                    <x-filament::icon
                        :icon="$group['icon']"
                        class="h-7 w-7 text-primary-600"
                    />
                    <h3 class="font-semibold">{{ $group['title'] }}</h3>
                </div>

                <div class="mt-4 space-y-2 text-sm">
                    @foreach ($group['reports'] as [$label, $url])
                        <a
                            href="{{ $url }}"
                            class="block font-medium text-primary-600 hover:text-primary-800 hover:underline"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="rounded-xl border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-gray-700">
        Semua 12 report tersedia dari halaman ini. Catatan batasan akurasi untuk Stock Aging, Discrepancy, dan by Location ada di halaman masing-masing.
    </div>
</x-filament-panels::page>
