<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data="{
            selectedYear: '{{ date('Y') }}',
            selectedMonth: '{{ date('F') }}',
            periodMonths: '1',

            monthNames: [
                'January', 'February', 'March',
                'April', 'May', 'June',
                'July', 'August', 'September',
                'October', 'November', 'December'
            ],

            get preview() {
                const startIndex = this.monthNames.indexOf(this.selectedMonth);

                const endDate = new Date(
                    Number(this.selectedYear),
                    startIndex + Number(this.periodMonths) - 1,
                    1
                );

                const endMonth = this.monthNames[endDate.getMonth()];
                const endYear = endDate.getFullYear();

                if (this.periodMonths === '1') {
                    return this.selectedMonth + ' ' + this.selectedYear;
                }

                return this.selectedMonth + ' ' + this.selectedYear
                    + ' - ' + endMonth + ' ' + endYear;
            }
        }"
    >

        {{-- HEADER --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-sm text-primary-600 dark:text-primary-400">
                    <x-filament::icon
                        icon="heroicon-o-chart-bar-square"
                        class="h-5 w-5"
                    />
                    <span class="font-semibold">REPORTING CENTER</span>
                </div>

                <h2 class="mt-2 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                    Purchase Order Report
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Generate and export purchase order reports by period.
                </p>
            </div>

            <div class="flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 dark:border-gray-700 dark:bg-gray-900">
                <x-filament::icon
                    icon="heroicon-o-document-chart-bar"
                    class="h-5 w-5 text-primary-600"
                />

                <span class="text-sm font-medium">
                    Excel Reporting
                </span>
            </div>
        </div>


        {{-- REPORT FILTER --}}
        <form
            method="GET"
            action="{{ url('/test-po-export') }}"
            target="_blank"
            class="space-y-6"
        >

            <x-filament::section>
                <x-slot name="heading">
                    Report Configuration
                </x-slot>

                <x-slot name="description">
                    Select the reporting period and data filters.
                </x-slot>

                {{-- PERIOD --}}
                <div class="space-y-4">

                    <div class="flex items-center gap-2">
                        <x-filament::icon
                            icon="heroicon-o-calendar-days"
                            class="h-5 w-5 text-primary-600"
                        />

                        <h3 class="font-semibold text-gray-950 dark:text-white">
                            Reporting Period
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- YEAR --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Reporting Year
                            </label>

                            <select
                                name="start_year"
                                x-model="selectedYear"
                                class="w-full rounded-xl border-gray-300 bg-white px-3 py-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900"
                            >
                                @foreach ($years as $year)
                                    <option value="{{ $year }}"
                                        @selected($year == date('Y'))>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- MONTH --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Starting Month
                            </label>

                            <select
                                name="start_month"
                                x-model="selectedMonth"
                                class="w-full rounded-xl border-gray-300 bg-white px-3 py-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900"
                            >
                                @foreach ([
                                    'January', 'February', 'March',
                                    'April', 'May', 'June',
                                    'July', 'August', 'September',
                                    'October', 'November', 'December'
                                ] as $month)
                                    <option value="{{ $month }}"
                                        @selected($month == date('F'))>
                                        {{ $month }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    {{-- DURATION --}}
                    <div class="pt-2">
                        <label class="mb-3 block text-sm font-medium">
                            Report Duration
                        </label>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="period_months"
                                    value="1"
                                    x-model="periodMonths"
                                    class="peer sr-only"
                                    checked
                                >

                                <div class="rounded-xl border-2 border-gray-200 bg-white p-4 transition peer-checked:border-primary-500 peer-checked:bg-primary-50 dark:border-gray-700 dark:bg-gray-900 dark:peer-checked:bg-primary-950">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold">
                                            1 Month
                                        </span>

                                        <x-filament::icon
                                            icon="heroicon-o-calendar"
                                            class="h-6 w-6 text-gray-400 peer-checked:text-primary-600"
                                        />
                                    </div>

                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Single month report
                                    </p>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="period_months"
                                    value="2"
                                    x-model="periodMonths"
                                    class="peer sr-only"
                                >

                                <div class="rounded-xl border-2 border-gray-200 bg-white p-4 transition peer-checked:border-primary-500 peer-checked:bg-primary-50 dark:border-gray-700 dark:bg-gray-900 dark:peer-checked:bg-primary-950">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold">
                                            2 Months
                                        </span>

                                        <x-filament::icon
                                            icon="heroicon-o-calendar-days"
                                            class="h-6 w-6 text-gray-400"
                                        />
                                    </div>

                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Two consecutive months
                                    </p>
                                </div>
                            </label>

                        </div>
                    </div>

                </div>

                <div class="my-6 border-t border-gray-200 dark:border-gray-700"></div>

                {{-- ADDITIONAL FILTER --}}
                <div class="space-y-4">

                    <div class="flex items-center gap-2">
                        <x-filament::icon
                            icon="heroicon-o-funnel"
                            class="h-5 w-5 text-primary-600"
                        />

                        <h3 class="font-semibold text-gray-950 dark:text-white">
                            Additional Filters
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- CUSTOMER --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Customer
                            </label>

                            <select
                                name="customer_id"
                                class="w-full rounded-xl border-gray-300 bg-white px-3 py-3 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900"
                            >
                                <option value="">All Customers</option>

                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}">
                                        {{ $customer->customer_name }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="mt-1 text-xs text-gray-500">
                                Optional customer filter.
                            </p>
                        </div>

                        {{-- ARTICLE NAME --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Article Name
                            </label>

                            <select
                                name="article_name_id"
                                class="w-full rounded-xl border-gray-300 bg-white px-3 py-3 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900"
                            >
                                <option value="">All Articles</option>

                                @foreach ($articleNames as $articleName)
                                    <option value="{{ $articleName->id }}">
                                        {{ $articleName->article_name }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="mt-1 text-xs text-gray-500">
                                Optional article filter.
                            </p>
                        </div>

                    </div>
                </div>

            </x-filament::section>


            {{-- REPORT PREVIEW --}}
            <x-filament::section>
                <x-slot name="heading">
                    Report Preview
                </x-slot>

                <div class="rounded-xl border border-primary-200 bg-primary-50 p-5 dark:border-primary-800 dark:bg-primary-950">

                    <div class="flex items-start gap-3">
                        <div class="rounded-lg bg-primary-100 p-3 dark:bg-primary-900">
                            <x-filament::icon
                                icon="heroicon-o-document-chart-bar"
                                class="h-7 w-7 text-primary-600 dark:text-primary-400"
                            />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary-700 dark:text-primary-300">
                                Selected Reporting Period
                            </p>

                            <h3
                                class="mt-1 text-xl font-bold text-primary-950 dark:text-white"
                                x-text="preview"
                            ></h3>

                            <p class="mt-2 text-sm text-primary-700 dark:text-primary-300">
                                <span x-text="periodMonths"></span>
                                month(s) selected
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3">

                        <div class="rounded-lg bg-white/80 p-3 dark:bg-gray-900/70">
                            <p class="text-xs text-gray-500">
                                Export Sheets
                            </p>
                            <p class="mt-1 font-semibold">
                                Summary + Detail
                            </p>
                        </div>

                        <div class="rounded-lg bg-white/80 p-3 dark:bg-gray-900/70">
                            <p class="text-xs text-gray-500">
                                File Format
                            </p>
                            <p class="mt-1 font-semibold">
                                Excel (.xlsx)
                            </p>
                        </div>

                    </div>

                </div>

                <div class="mt-5 flex justify-end">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-arrow-down-tray"
                        size="lg"
                    >
                        Export Excel Report
                    </x-filament::button>
                </div>

            </x-filament::section>

        </form>

    </div>
</x-filament-panels::page>
