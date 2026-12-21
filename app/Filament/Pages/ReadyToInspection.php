<?php

namespace App\Filament\Pages;

use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReadyToInspection extends Page
{
    protected string $view = 'filament.pages.ready-to-inspection';

    protected static ?string $navigationLabel = 'Ready to Inspection';
    protected static ?string $title = 'Ready to Inspection';
    protected static string|\UnitEnum|null $navigationGroup = 'Stock';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?int $navigationSort = 3;
    protected static ?string $slug = 'ready-to-inspection';

    public string $search = '';
    public string $poFilter = '';
    public string $articleFilter = '';
    public string $colourFilter = '';
    public string $monthOrderFilter = '';
    public array $hiddenSizes = [];
    public bool $showSizeSettings = false;

    public function getSizesProperty(): array
    {
        return range(28, 47);
    }

    public function toggleSize(int $size): void
    {
        if (! in_array($size, $this->sizes, true)) {
            return;
        }

        if (in_array($size, $this->hiddenSizes, true)) {
            $this->hiddenSizes = array_values(array_diff($this->hiddenSizes, [$size]));
        } else {
            $this->hiddenSizes[] = $size;
            $this->hiddenSizes = array_values(array_unique(array_map('intval', $this->hiddenSizes)));
        }
    }

    public function showAllSizes(): void
    {
        $this->hiddenSizes = [];
    }

    private function baseQuery(): Builder
    {
        $query = DB::table('stock_ledger_entries as ledger')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ledger.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->where('ledger.bucket', 'ready_inspection')
            ->select([
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
            ])
            ->selectRaw('SUM(ledger.quantity) as stock_qty')
            ->groupBy(
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size'
            )
            ->havingRaw('SUM(ledger.quantity) <> 0');

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(function (Builder $where) use ($like) {
                $where->where('po.po_number', 'like', $like)
                    ->orWhere('a.article_no', 'like', $like)
                    ->orWhere('an.article_name', 'like', $like)
                    ->orWhere('ac.colour_name', 'like', $like);
            });
        }

        $monthTerm = trim($this->monthOrderFilter);
        if ($monthTerm !== '') {
            $parts = preg_split('/\s+/', strtoupper($monthTerm));
            $monthToken = $parts[0] ?? '';
            $yearToken = $parts[1] ?? '';
            $monthNumber = null;

            if (preg_match('/^\d{1,2}$/', $monthToken)) {
                $number = (int) $monthToken;
                $monthNumber = ($number >= 1 && $number <= 12) ? $number : null;
            } elseif ($monthToken !== '') {
                try {
                    $monthNumber = Carbon::parse($monthToken . ' 2000')->month;
                } catch (\Throwable $e) {
                    $monthNumber = null;
                }
            }

            if ($monthNumber !== null) {
                $monthAbbr = strtolower(Carbon::create(2000, $monthNumber, 1)->format('M'));
                $query->where(function (Builder $where) use ($monthNumber, $monthAbbr, $yearToken) {
                    $where->where(function (Builder $monthWhere) use ($monthNumber, $monthAbbr) {
                        $monthWhere->whereRaw('CAST(po.order_month AS UNSIGNED) = ?', [$monthNumber])
                            ->orWhereRaw('LOWER(LEFT(po.order_month, 3)) = ?', [$monthAbbr]);
                    });

                    if ($yearToken !== '' && preg_match('/^\d{4}$/', $yearToken)) {
                        $where->where('po.order_year', (int) $yearToken);
                    }
                });
            } else {
                $like = '%' . addcslashes($monthTerm, '%_\\') . '%';
                $query->where(function (Builder $where) use ($like) {
                    $where->whereRaw("CONCAT(UPPER(LEFT(po.order_month, 3)), ' ', po.order_year) LIKE ?", [$like])
                        ->orWhere('po.order_month', 'like', $like)
                        ->orWhere('po.order_year', 'like', $like);
                });
            }
        }

        foreach ([
            ['po.po_number', $this->poFilter],
            ['a.article_no', $this->articleFilter],
            ['ac.colour_name', $this->colourFilter],
        ] as [$column, $value]) {
            if (trim($value) !== '') {
                $query->where($column, 'like', '%' . addcslashes(trim($value), '%_\\') . '%');
            }
        }

        return $query;
    }

    public function getStockRowsProperty()
    {
        $records = $this->baseQuery()
            ->orderBy('po.po_number')
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('i.size')
            ->get();

        $grouped = [];
        foreach ($records as $record) {
            $key = implode('|', [
                $record->po_number ?? '',
                $record->order_month ?? '',
                $record->order_year ?? '',
                $record->article_no ?? '',
                $record->colour_name ?? '',
            ]);

            if (! isset($grouped[$key])) {
                $grouped[$key] = (object) [
                    'po_number' => $record->po_number,
                    'order_month' => $record->order_month,
                    'order_year' => $record->order_year,
                    'month_order_label' => $this->formatMonthOrder($record->order_month, $record->order_year),
                    'article_no' => $record->article_no,
                    'article_name' => $record->article_name,
                    'colour_name' => $record->colour_name,
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $record->size;
            $qty = (int) $record->stock_qty;
            if (array_key_exists($size, $grouped[$key]->sizes)) {
                $grouped[$key]->sizes[$size] += $qty;
                $grouped[$key]->total += $qty;
            }
        }

        return collect(array_values($grouped));
    }

    public function getGrandTotalProperty(): array
    {
        $totals = array_fill_keys($this->sizes, 0);
        $grand = 0;

        foreach ($this->stockRows as $row) {
            foreach ($this->sizes as $size) {
                $totals[$size] += $row->sizes[$size] ?? 0;
            }
            $grand += $row->total;
        }

        return ['sizes' => $totals, 'total' => $grand];
    }

    private function formatMonthOrder($month, $year): string
    {
        $month = trim((string) $month);
        if ($month === '') {
            return $year ? (string) $year : '-';
        }

        try {
            if (is_numeric($month)) {
                $number = (int) $month;
                $label = ($number >= 1 && $number <= 12)
                    ? Carbon::create(2000, $number, 1)->format('M')
                    : substr($month, 0, 3);
            } else {
                $label = Carbon::parse($month . ' 2000')->format('M');
            }
        } catch (\Throwable $e) {
            $label = substr($month, 0, 3);
        }

        return strtoupper($label) . ($year ? ' ' . $year : '');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->poFilter = '';
        $this->articleFilter = '';
        $this->colourFilter = '';
        $this->monthOrderFilter = '';
    }
}
