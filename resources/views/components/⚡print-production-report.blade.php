<?php

use Livewire\Component;
use App\Models\ProductionScanLog;
use App\Models\ProductionReceipt;
use App\Models\Brand;
use App\Models\Item;
use App\Models\ArticleColour;
use Livewire\Attributes\Url;

new class extends Component
{
    public string $startDate = '';
    public string $endDate = '';

    public string $lineFilter = '';
    
    #[Url]
    public string $loriFilter = '';
    
    #[Url]
    public string $startHourFilter = '';
    
    #[Url]
    public string $endHourFilter = '';

    #[Url]
    public string $brandFilter = '';
    
    #[Url]
    public string $itemFilter = '';
    
    #[Url]
    public string $colourFilter = '';

    #[Url]
    public string $viewMode = 'matrix';

    public array $sizes = [];

    public array $hiddenSizes = [];

    public array $matrix = [];

    public function mount(): void
    {
        $this->sizes = range(28, 47);
        
        if ($this->startDate === '') {
            $this->startDate = now()->startOfMonth()->format('Y-m-d');
        }

        if ($this->endDate === '') {
            $this->endDate = now()->format('Y-m-d');
        }
    }

    public function getLineOptions(): array
    {
        return ProductionReceipt::query()->whereNotNull('line_name')->distinct()->orderBy('line_name')->pluck('line_name', 'line_name')->toArray();
    }

    public function getLoriOptions(): array
    {
        return ProductionReceipt::query()->whereNotNull('lori_number')->distinct()->orderBy('lori_number')->pluck('lori_number', 'lori_number')->toArray();
    }

    public function getHourOptions(): array
    {
        return ProductionReceipt::query()->whereNotNull('hour_period')->distinct()->orderBy('hour_period')->pluck('hour_period', 'hour_period')->mapWithKeys(fn ($hour) => [$hour => substr($hour, 0, 5)])->toArray();
    }

    public function getBrandOptions(): array
    {
        return Brand::query()->where('is_active', true)->orderBy('brand_name')->pluck('brand_name', 'id')->toArray();
    }

    public function getItemOptions(): array
    {
        return Item::query()->with('article')->where('is_active', true)->orderBy('item_code')->get()->mapWithKeys(fn ($item) => [
            $item->id => ($item->article?->article_no ?? '-') . ' - Size ' . $item->size,
        ])->toArray();
    }

    public function getColourOptions(): array
    {
        return ArticleColour::query()->where('is_active', true)->orderBy('colour_name')->pluck('colour_name', 'id')->toArray();
    }

    public function getFilteredLogs()
    {
        $query = ProductionScanLog::query()
            ->with([
                'productionReceipt',
                'item.article.brand',
                'item.article.articleName',
                'item.articleColour',
                'inputBy',
            ]);

        $query->whereHas('productionReceipt', function ($q) {
            if ($this->startDate !== '') {
                $q->whereDate('production_date', '>=', $this->startDate);
            }

            if ($this->endDate !== '') {
                $q->whereDate('production_date', '<=', $this->endDate);
            }

            if ($this->lineFilter !== '') {
                $q->where('line_name', $this->lineFilter);
            }

            if ($this->loriFilter !== '') {
                $q->where('lori_number', $this->loriFilter);
            }

            if ($this->startHourFilter !== '') {
                $q->whereTime('hour_period', '>=', $this->startHourFilter);
            }

            if ($this->endHourFilter !== '') {
                $q->whereTime('hour_period', '<=', $this->endHourFilter);
            }
        });

        if ($this->brandFilter !== '') {
            $query->whereHas('item.article', function ($q) {
                $q->where('brand_id', $this->brandFilter);
            });
        }

        if ($this->itemFilter !== '') {
            $query->where('item_id', $this->itemFilter);
        }

        if ($this->colourFilter !== '') {
            $query->whereHas('item.articleColour', function ($q) {
                $q->where('id', $this->colourFilter);
            });
        }

        return $query
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->get();
    }
    public function getMatrixReport(): array
    {
        $logs = $this->getFilteredLogs();

        $matrix = [];

        $sizeTotals = array_fill_keys($this->sizes, 0);

        $grandTotal = 0;

        foreach ($logs as $log) {
            $item = $log->item;

            if (!$item || !$item->article) {
                continue;
            }

            $article = $item->article;
            $colour = $item->articleColour;

            $key = $article->id . '-' . ($colour?->id ?? 0);

            if (!isset($matrix[$key])) {
                $matrix[$key] = [
                    'brand' => $article->brand?->brand_name ?? '-',
                    'item' => $article->articleName?->article_name ?? '-',
                    'colour' => $colour?->colour_name ?? '-',
                    'article' => $article->article_no,
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $item->size;
            $quantity = (int) $log->quantity;

            if (isset($matrix[$key]['sizes'][$size])) {
                $matrix[$key]['sizes'][$size] += $quantity;
                $sizeTotals[$size] += $quantity;
            }

            $matrix[$key]['total'] += $quantity;
            $grandTotal += $quantity;
        }

        return [
            'rows' => array_values($matrix),
            'size_totals' => $sizeTotals,
            'grand_total' => $grandTotal,
        ];
    }

    public function getDetailReport()
    {
        return $this->getFilteredLogs();
    }

    public function toggleSize(int $size): void
    {
        if (in_array($size, $this->hiddenSizes)) {
            $this->hiddenSizes = array_values(
                array_diff($this->hiddenSizes, [$size])
            );
        } else {
            $this->hiddenSizes[] = $size;
        }
    }
};
?>

<div class="mx-auto max-w-screen-2xl space-y-6 p-6 text-slate-800">
    <div class="no-print flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Production Report</h1>
            <p class="text-sm text-slate-500">Filter transaksi, pilih tampilan, lalu cetak laporan.</p>
        </div>

        <div class="flex gap-2">
            <button
                type="button"
                wire:click="$set('viewMode', 'matrix')"
                class="rounded-lg px-4 py-2 text-sm font-semibold {{ $viewMode === 'matrix' ? 'bg-blue-700 text-white' : 'bg-white ring-1 ring-slate-300' }}"
            >
                Matrix
            </button>

            <button
                type="button"
                wire:click="$set('viewMode', 'detail')"
                class="rounded-lg px-4 py-2 text-sm font-semibold {{ $viewMode === 'detail' ? 'bg-blue-700 text-white' : 'bg-white ring-1 ring-slate-300' }}"
            >
                Detail
            </button>
            
            <button
                type="button"
                onclick="window.print()"
                class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white"
            >
                Print
            </button>
        </div>
    </div>

    <section class="no-print grid gap-4 rounded-xl border bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm">
            Start date
            <input type="date" wire:model.live="startDate" class="mt-1 w-full rounded-lg border-slate-300">
        </label>

        <label class="text-sm">
            End date
            <input type="date" wire:model.live="endDate" class="mt-1 w-full rounded-lg border-slate-300">
        </label>

        <label class="text-sm">
            Line
            <select wire:model.live="lineFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">All lines</option>
                @foreach ($this->getLineOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            Lori
            <select wire:model.live="loriFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">All lori</option>
                @foreach ($this->getLoriOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            From hour
            <select wire:model.live="startHourFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">Any</option>
                @foreach ($this->getHourOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            To hour
            <select wire:model.live="endHourFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">Any</option>
                @foreach ($this->getHourOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            Brand
            <select wire:model.live="brandFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">All brands</option>
                @foreach ($this->getBrandOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            Item / size
            <select wire:model.live="itemFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">All items</option>
                @foreach ($this->getItemOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm lg:col-span-2">
            Colour
            <select wire:model.live="colourFilter" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">All colours</option>
                @foreach ($this->getColourOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </section>

    <main class="print-report overflow-x-auto rounded-xl border bg-white p-5 space-y-5">
            <header class="mb-5 text-center">
                <h2 class="text-xl font-bold">PRODUCTION REPORT — {{ strtoupper($viewMode) }}</h2>
                <p class="text-sm">WAREHOUSE MANAGEMENT SYSTEM</p>
                <p class="text-xs text-slate-500">
                    {{ $startDate ?: 'All dates' }} — {{ $endDate ?: 'All dates' }}
                    · Printed {{ now()->format('d/m/Y H:i') }}
                </p>
            </header>

        @if ($viewMode === 'matrix')
            <section class="no-print rounded-xl border border-slate-200 bg-white p-5 mt-6 mb-5">
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-800">
                        Size Run
                    </h3>
                    <p class="text-xs text-slate-500">
                        Klik ukuran untuk Hide / Show kolom pada Matrix Report.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach ($sizes as $size)
                        <button
                            type="button"
                            wire:click="toggleSize({{ $size }})"
                            class="min-w-10 rounded-lg px-3 py-2 text-sm font-semibold
                                {{ in_array($size, $hiddenSizes)
                                    ? 'bg-slate-100 text-slate-400 ring-1 ring-slate-200'
                                    : 'bg-blue-700 text-white' }}"
                        >
                            {{ $size }}
                        </button>
                    @endforeach
                </div>
            </section>
        @endif 
        


        @if ($viewMode === 'matrix')
            @php($report = $this->getMatrixReport())

            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border p-2">Brand</th>
                        <th class="border p-2">Item</th>
                        <th class="border p-2">Colour</th>
                        <th class="border p-2">Article</th>
                        @foreach ($sizes as $size)
                            @if (!in_array($size, $hiddenSizes))
                                <th class="border p-1">{{ $size }}</th>
                            @endif
                        @endforeach
                        <th class="border p-2">Total</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            <td class="border p-2">{{ $row['brand'] }}</td>
                            <td class="border p-2">{{ $row['item'] }}</td>
                            <td class="border p-2">{{ $row['colour'] }}</td>
                            <td class="border p-2">{{ $row['article'] }}</td>
                            @foreach ($sizes as $size)
                                @if (!in_array($size, $hiddenSizes))
                                    <td class="border p-1 text-center">
                                        {{ $row['sizes'][$size] == 0 ? '' : $row['sizes'][$size] }}
                                    </td>
                                @endif
                            @endforeach
                            <td class="border p-2 text-right font-semibold">{{ $row['total'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($showSizes ? count($sizes) : 0) + 5 }}" class="border p-6 text-center text-slate-500">
                                No production records match these filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <tfoot>
                    <tr class="bg-slate-100 font-bold">
                        <td colspan="4" class="border p-2 text-center">
                            TOTAL
                        </td>

                        @foreach ($sizes as $size)
                            @if (!in_array($size, $hiddenSizes))
                                <td class="border p-1 text-center">
                                    {{ $report['size_totals'][$size] == 0 ? '' : $report['size_totals'][$size] }}
                                </td>
                            @endif
                        @endforeach
                        
                        <td class="border p-2 text-right">
                            {{ $report['grand_total'] }}
                        </td>
                    </tr>
                    
                </tfoot>
            </table>
        @else
            @php($logs = $this->getDetailReport())

            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border p-2">Production date</th>
                        <th class="border p-2">Hour</th>
                        <th class="border p-2">Line</th>
                        <th class="border p-2">Lori</th>
                        <th class="border p-2">Brand</th>
                        <th class="border p-2">Item</th>
                        <th class="border p-2">Colour</th>
                        <th class="border p-2">Article</th>
                        <th class="border p-2">Size</th>
                        <th class="border p-2">Qty</th>
                        <th class="border p-2">Scanned at</th>
                        <th class="border p-2">Input by</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="border p-2">{{ $log->productionReceipt?->production_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="border p-2">{{ substr($log->productionReceipt?->hour_period ?? '', 0, 5) }}</td>
                            <td class="border p-2">{{ $log->productionReceipt?->line_name ?? '-' }}</td>
                            <td class="border p-2">{{ $log->productionReceipt?->lori_number ?? '-' }}</td>
                            <td class="border p-2">{{ $log->item?->article?->brand?->brand_name ?? '-' }}</td>
                            <td class="border p-2">{{ $log->item?->article?->articleName?->article_name ?? '-' }}</td>
                            <td class="border p-2">{{ $log->item?->articleColour?->colour_name ?? '-' }}</td>
                            <td class="border p-2">{{ $log->item?->article?->article_no ?? '-' }}</td>
                            <td class="border p-2 text-center">{{ $log->item?->size ?? '-' }}</td>
                            <td class="border p-2 text-right">{{ $log->quantity }}</td>
                            <td class="border p-2">{{ $log->scanned_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                            <td class="border p-2">{{ $log->inputBy?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="border p-6 text-center text-slate-500">
                                No production records match these filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <tfoot>
                    <tr class="bg-slate-100 font-bold">
                        <td colspan="9" class="border p-2 text-right">
                            TOTAL QUANTITY
                        </td>

                        <td class="border p-2 text-right">
                            {{ $logs->sum('quantity') }}
                        </td>

                        <td colspan="2" class="border p-2 text-center">
                            {{ $logs->count() }} transactions
                        </td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </main>


        
    <style>
        @media print {
            @page {
                size: landscape;
                margin: 10mm;
            }

            body {
                background: #fff !important;
            }

            .no-print {
                display: none !important;
            }

            .print-report {
                border: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            .print-report table {
                font-size: 8pt;
            }

            .print-report th,
            .print-report td {
                padding: 3px !important;
            }
        }
    </style>
</div>