<?php

namespace App\Filament\Pages;

use App\Models\Brand;
use App\Models\Item;
use App\Models\ArticleColour;
use App\Models\ProductionReceipt;
use Filament\Pages\Page;
use App\Models\ProductionScanLog;
use Livewire\WithPagination;
use App\Exports\ProductionReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Notifications\Notification;

class ProductionReport extends Page
{
    use WithPagination;
    protected string $view = 'filament.pages.production-report';

    protected static ?string $navigationLabel = 'Production Report';

    protected static ?string $title = 'Production Report';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'production-report';

    public string $startDate = '';

    public string $endDate = '';

    public string $lineFilter = '';

    public string $loriFilter = '';

    public string $startHourFilter = '';

    public string $endHourFilter = '';

    public string $brandFilter = '';

    public string $itemFilter = '';

    public string $colourFilter = '';

    public array $groupBy = [
        'production_date',
        'line_name',
        'lori_number',
        'hour_period',
        'brand',
        'article',
        'colour',
        'size',
    ];

    public string $viewMode = 'matrix';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
    }

    public function getLineOptions(): array
    {
        return ProductionReceipt::query()
            ->whereNotNull('line_name')
            ->distinct()
            ->orderBy('line_name')
            ->pluck('line_name', 'line_name')
            ->toArray();
    }

    public function getLoriOptions(): array
    {
        return ProductionReceipt::query()
            ->whereNotNull('lori_number')
            ->distinct()
            ->orderBy('lori_number')
            ->pluck('lori_number', 'lori_number')
            ->toArray();
    }

    public function getHourOptions(): array
    {
        return ProductionReceipt::query()
            ->whereNotNull('hour_period')
            ->distinct()
            ->orderBy('hour_period')
            ->pluck('hour_period', 'hour_period')
            ->mapWithKeys(fn ($hour) => [
                $hour => substr($hour, 0, 5),
            ])
            ->toArray();
    }

    public function getBrandOptions(): array
    {
        return Brand::query()
            ->where('is_active', true)
            ->orderBy('brand_name')
            ->pluck('brand_name', 'id')
            ->toArray();
    }

    public function getItemOptions(): array
    {
        return Item::query()
            ->with('article')
            ->where('is_active', true)
            ->orderBy('item_code')
            ->get()
            ->mapWithKeys(function ($item) {
                $articleNo = $item->article->article_no ?? '-';

                return [
                    $item->id => $articleNo . ' - Size ' . $item->size,
                ];
            })
            ->toArray();
    }

    public function getColourOptions(): array
    {
        return ArticleColour::query()
            ->where('is_active', true)
            ->orderBy('colour_name')
            ->pluck('colour_name', 'id')
            ->toArray();
    }

    private function filteredScanLogsQuery()
    {
        return ProductionScanLog::query()
            ->whereHas('productionReceipt', function ($query) {
                if ($this->startDate) {
                    $query->whereDate('production_date', '>=', $this->startDate);
                }

                if ($this->endDate) {
                    $query->whereDate('production_date', '<=', $this->endDate);
                }

                if ($this->lineFilter !== '') {
                    $query->where('line_name', $this->lineFilter);
                }

                if ($this->loriFilter !== '') {
                    $query->where('lori_number', $this->loriFilter);
                }

                if ($this->startHourFilter !== '') {
                    $query->whereTime('hour_period', '>=', $this->startHourFilter);
                }

                if ($this->endHourFilter !== '') {
                    $query->whereTime('hour_period', '<=', $this->endHourFilter);
                }
            })
            ->when($this->brandFilter !== '', function ($query) {
                $query->whereHas('item.article', function ($articleQuery) {
                    $articleQuery->where('brand_id', $this->brandFilter);
                });
            })
            ->when($this->itemFilter !== '', function ($query) {
                $query->where('item_id', $this->itemFilter);
            })
            ->when($this->colourFilter !== '', function ($query) {
                $query->whereHas('item', function ($itemQuery) {
                    $itemQuery->where('article_colour_id', $this->colourFilter);
                });
            });
    }

    public function getReportSummary(): array
    {
        $query = $this->filteredScanLogsQuery();

        return [
            'total_quantity' => (clone $query)->sum('quantity'),

            'total_transactions' => (clone $query)->count(),

            'total_item_sizes' => (clone $query)
                ->distinct()
                ->count('item_id'),

            'total_receipts' => (clone $query)
                ->distinct()
                ->count('production_receipt_id'),
        ];
    }

    public function getMatrixReport(): array
    {
        $sizes = range(28, 47);

        $logs = $this->filteredScanLogsQuery()
            ->with([
                'productionReceipt',
                'item.article.brand',
                'item.article.articleName',
                'item.articleColour',
            ])
            ->get();

        $matrix = [];

        $sizeTotals = array_fill_keys($sizes, 0);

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
                    'brand' => $article->brand->brand_name ?? '-',
                    'item' => $article->articleName->article_name ?? '-',
                    'colour' => $colour->colour_name ?? '-',
                    'article' => $article->article_no,
                    'sizes' => array_fill_keys($sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $item->size;
            $quantity = (int) $log->quantity;

            if (isset($matrix[$key]['sizes'][$size])) {
                $matrix[$key]['sizes'][$size] += $quantity;

                $sizeTotals[$size] += $quantity;

                $matrix[$key]['total'] += $quantity;

                $grandTotal += $quantity;
            }
        }

        return [
            'sizes' => $sizes,
            'rows' => array_values($matrix),
            'size_totals' => $sizeTotals,
            'grand_total' => $grandTotal,
        ];
    }

    public function getDetailReport()
    {
        return $this->filteredScanLogsQuery()
            ->with([
                'productionReceipt',
                'item.article.brand',
                'item.article.articleName',
                'item.articleColour',
                'inputBy',
            ])
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->paginate(50);
    }

    public function moveGroupUp(int $index): void
    {
        if ($index <= 0 || !isset($this->groupBy[$index])) {
            return;
        }

        $groups = $this->groupBy;

        [$groups[$index - 1], $groups[$index]] = [
            $groups[$index],
            $groups[$index - 1],
        ];

        $this->groupBy = array_values($groups);
    }

    public function moveGroupDown(int $index): void
    {
        $lastIndex = count($this->groupBy) - 1;

        if ($index < 0 || $index >= $lastIndex) {
            return;
        }

        $groups = $this->groupBy;

        [$groups[$index], $groups[$index + 1]] = [
            $groups[$index + 1],
            $groups[$index],
        ];

        $this->groupBy = array_values($groups);
    }

    public function removeGroup(string $group): void
    {
        $this->groupBy = array_values(
            array_filter(
                $this->groupBy,
                fn ($item) => $item !== $group
            )
        );
    }



    public function exportExcel()
    {
        $rows = [];

        if ($this->viewMode === 'matrix') {

            $matrix = $this->getMatrixReport();

            $rows[] = ['PRODUCTION REPORT - MATRIX'];
            $rows[] = [
                'Period',
                $this->startDate ?: 'All Dates',
                'To',
                $this->endDate ?: 'All Dates',
            ];
            $rows[] = [];

            $headers = [
                'BRAND',
                'ITEM',
                'COLOUR',
                'ARTICLE',
            ];

            foreach ($matrix['sizes'] as $size) {
                $headers[] = $size;
            }

            $headers[] = 'TOTAL';

            $rows[] = $headers;

            foreach ($matrix['rows'] as $row) {
                $excelRow = [
                    $row['brand'],
                    $row['item'],
                    $row['colour'],
                    $row['article'],
                ];

                foreach ($matrix['sizes'] as $size) {
                    $excelRow[] = $row['sizes'][$size] ?? 0;
                }

                $excelRow[] = $row['total'];

                $rows[] = $excelRow;
            }

            $totalRow = ['', '', '', 'GRAND TOTAL'];

            foreach ($matrix['sizes'] as $size) {
                $totalRow[] = $matrix['size_totals'][$size];
            }

            $totalRow[] = $matrix['grand_total'];

            $rows[] = $totalRow;

            $sheetName = 'Production Matrix';

        } else {

            $logs = $this->filteredScanLogsQuery()
                ->with([
                    'productionReceipt',
                    'item.article.brand',
                    'item.article.articleName',
                    'item.articleColour',
                    'inputBy',
                ])
                ->orderByDesc('scanned_at')
                ->orderByDesc('id')
                ->get();

            $rows[] = ['PRODUCTION REPORT - DETAIL'];
            $rows[] = [
                'Period',
                $this->startDate ?: 'All Dates',
                'To',
                $this->endDate ?: 'All Dates',
            ];
            $rows[] = [];

            $rows[] = [
                'PRODUCTION DATE',
                'HOUR',
                'LINE',
                'LORI',
                'BRAND',
                'ITEM',
                'ARTICLE',
                'COLOUR',
                'SIZE',
                'BARCODE',
                'QUANTITY',
                'METHOD',
                'INPUT BY',
                'SCANNED AT',
            ];

            foreach ($logs as $log) {
                $rows[] = [
                    $log->productionReceipt?->production_date?->format('d/m/Y') ?? '-',
                    substr($log->productionReceipt?->hour_period ?? '', 0, 5),
                    $log->productionReceipt?->line_name ?? '-',
                    $log->productionReceipt?->lori_number ?? '-',
                    $log->item?->article?->brand?->brand_name ?? '-',
                    $log->item?->article?->articleName?->article_name ?? '-',
                    $log->item?->article?->article_no ?? '-',
                    $log->item?->articleColour?->colour_name ?? '-',
                    $log->item?->size ?? '-',
                    $log->barcode ?? '-',
                    $log->quantity,
                    $log->input_method,
                    $log->inputBy?->name ?? '-',
                    $log->scanned_at?->format('d/m/Y H:i:s') ?? '-',
                ];
            }

            $sheetName = 'Production Detail';
        }

        $fileName = 'Production_Report_'
            . ucfirst($this->viewMode) . '_'
            . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ProductionReportExport($rows, $sheetName),
            $fileName
        );
    }



    public function resetFilters(): void
    {
        $this->lineFilter = '';
        $this->loriFilter = '';
        $this->startHourFilter = '';
        $this->endHourFilter = '';
        $this->brandFilter = '';
        $this->itemFilter = '';
        $this->colourFilter = '';

        $this->groupBy = [
            'production_date',
            'line_name',
            'lori_number',
            'hour_period',
            'brand',
            'article',
            'colour',
            'size',
        ];
        
        $this->viewMode = 'matrix';

        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
    }

}
