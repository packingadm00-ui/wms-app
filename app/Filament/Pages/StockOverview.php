<?php

namespace App\Filament\Pages;

use App\Services\StockLedgerService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use App\Exports\Stock\StockWorkbookExport;
use Maatwebsite\Excel\Facades\Excel;

class StockOverview extends Page
{
    protected string $view = 'filament.pages.stock-overview';

    protected static ?string $navigationLabel = 'Stock Overview';
    protected static ?string $title = 'Stock Overview';
    protected static string|\UnitEnum|null $navigationGroup = 'Stock';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?int $navigationSort = 1;
    protected static ?string $slug = 'stock-overview';

    public string $search = '';
    public string $monthOrderFilter = '';

    public function mount(): void
    {
        // Keep legacy Posted Allocations represented in the ledger; safe to rerun.
        app(StockLedgerService::class)->reconcilePostedAllocations();
    }

    private function stockQuery(): Builder
    {
        $query = DB::table('stock_ledger_entries as ledger')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ledger.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->select([
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
            ])
            ->selectRaw('SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as ready_qty', [StockLedgerService::READY])
            ->selectRaw('SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as release_qty', [StockLedgerService::RELEASE])
            ->selectRaw('SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as repair_qty', [StockLedgerService::REPAIR])
            // Month Order is part of the stock identity: never merge different months.
            ->groupBy(
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name'
            );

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
            $like = '%' . addcslashes($monthTerm, '%_\\') . '%';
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
                $query->where(function (Builder $where) use ($monthNumber, $monthAbbr, $yearToken, $like) {
                    $where->where(function (Builder $monthWhere) use ($monthNumber, $monthAbbr) {
                        $monthWhere->whereRaw('CAST(po.order_month AS UNSIGNED) = ?', [$monthNumber])
                            ->orWhereRaw('LOWER(LEFT(po.order_month, 3)) = ?', [$monthAbbr]);
                    });

                    if ($yearToken !== '' && preg_match('/^\d{4}$/', $yearToken)) {
                        $where->where('po.order_year', (int) $yearToken);
                    }
                });
            } else {
                $query->whereRaw(
                    "CONCAT(UPPER(LEFT(po.order_month, 3)), ' ', po.order_year) LIKE ?",
                    [$like]
                );
            }
        }

        return $query;
    }

    private function formatMonthOrder($month, $year): string
    {
        if ($month === null || $month === '') {
            return '-';
        }

        try {
            if (is_numeric($month)) {
                $monthNumber = (int) $month;
                if ($monthNumber < 1 || $monthNumber > 12) {
                    return strtoupper((string) $month) . ($year ? ' ' . $year : '');
                }
                $label = Carbon::create(2000, $monthNumber, 1)->format('M');
            } else {
                $label = Carbon::parse((string) $month . ' 2000')->format('M');
            }

            return strtoupper($label) . ($year ? ' ' . $year : '');
        } catch (\Throwable $e) {
            return strtoupper(substr((string) $month, 0, 3)) . ($year ? ' ' . $year : '');
        }
    }

    public function getStockRowsProperty()
    {
        return $this->stockQuery()
            ->orderBy('po.po_number')
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->get()
            ->map(function ($row) {
                $row->month_order_label = $this->formatMonthOrder($row->order_month, $row->order_year);
                $row->ready_qty = (int) $row->ready_qty;
                $row->release_qty = (int) $row->release_qty;
                $row->repair_qty = (int) $row->repair_qty;
                $row->stock_total = $row->ready_qty + $row->release_qty + $row->repair_qty;
                return $row;
            });
    }

    public function getStockSummaryProperty(): array
    {
        $rows = $this->stockQuery()->get();
        $ready = (int) $rows->sum('ready_qty');
        $release = (int) $rows->sum('release_qty');
        $repair = (int) $rows->sum('repair_qty');

        return [
            'total' => $ready + $release + $repair,
            'ready' => $ready,
            'release' => $release,
            'repair' => $repair,
        ];
    }

    public function exportStock()
    {
        $fileName = 'WMS_Stock_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new StockWorkbookExport(
                $this->search,
                $this->monthOrderFilter
            ),
            $fileName
        );
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->monthOrderFilter = '';
    }

    
}
