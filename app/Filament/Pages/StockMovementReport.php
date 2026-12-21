<?php

namespace App\Filament\Pages;

use App\Models\StockSnapshot;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class StockMovementReport extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.stock-movement-report';

    protected static ?string $slug = 'stock-reports/movement';

    protected static ?string $title = 'Stock Movement Report';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static bool $shouldRegisterNavigation = false;

    public string $fromDate = '';

    public string $toDate = '';

    public string $filterMonthOrder = '';

    public string $filterPo = '';

    public string $filterArticle = '';

    public string $filterColour = '';

    public string $filterBucket = '';

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'fromDate',
            'toDate',
            'filterMonthOrder',
            'filterPo',
            'filterArticle',
            'filterColour',
            'filterBucket',
        ], true)) {
            $this->resetPage();
        }
    }

    /**
     * Snapshot terakhir sebelum tanggal From.
     */
    protected function getOpeningSnapshotId(): ?int
    {
        return StockSnapshot::query()
            ->whereDate('snapshot_date', '<', $this->fromDate)
            ->orderByDesc('snapshot_date')
            ->orderByDesc('snapshot_time')
            ->orderByDesc('id')
            ->value('id');
    }

    /**
     * Snapshot terakhir pada atau sebelum tanggal To.
     */
    protected function getClosingSnapshotId(): ?int
    {
        return StockSnapshot::query()
            ->whereDate('snapshot_date', '<=', $this->toDate)
            ->orderByDesc('snapshot_date')
            ->orderByDesc('snapshot_time')
            ->orderByDesc('id')
            ->value('id');
    }

    /**
     * Query dasar untuk membaca detail snapshot.
     */
    protected function snapshotQuery(): Builder
    {
        return DB::table('stock_snapshot_details as ssd')
            ->join(
                'stock_snapshots as ss',
                'ss.id',
                '=',
                'ssd.stock_snapshot_id'
            )
            ->join(
                'purchase_order_details as pod',
                'pod.id',
                '=',
                'ssd.purchase_order_detail_id'
            )
            ->join(
                'purchase_orders as po',
                'po.id',
                '=',
                'pod.purchase_order_id'
            )
            ->join(
                'items as i',
                'i.id',
                '=',
                'ssd.item_id'
            )
            ->leftJoin(
                'articles as a',
                'a.id',
                '=',
                'i.article_id'
            )
            ->leftJoin(
                'article_names as an',
                'an.id',
                '=',
                'a.article_name_id'
            )
            ->leftJoin(
                'article_colours as ac',
                'ac.id',
                '=',
                'i.article_colour_id'
            );
    }

    /**
     * Pilihan filter berdasarkan data snapshot yang tersedia.
     */
    public function getFilterOptionsProperty(): array
    {
        $baseQuery = fn () => $this->snapshotQuery();

        return [
            'month_orders' => $baseQuery()
                ->select('po.order_month')
                ->whereNotNull('po.order_month')
                ->distinct()
                ->orderBy('po.order_month')
                ->pluck('po.order_month')
                ->filter()
                ->values(),

            'purchase_orders' => $baseQuery()
                ->select('po.po_number')
                ->whereNotNull('po.po_number')
                ->distinct()
                ->orderBy('po.po_number')
                ->pluck('po.po_number')
                ->filter()
                ->values(),

            'articles' => $baseQuery()
                ->select('a.article_no')
                ->whereNotNull('a.article_no')
                ->distinct()
                ->orderBy('a.article_no')
                ->pluck('a.article_no')
                ->filter()
                ->values(),

            'colours' => $baseQuery()
                ->select('ac.colour_name')
                ->whereNotNull('ac.colour_name')
                ->distinct()
                ->orderBy('ac.colour_name')
                ->pluck('ac.colour_name')
                ->filter()
                ->values(),

            'buckets' => [
                'ready_inspection' => 'Ready to Inspection',
                'release_inspection' => 'Release Inspection',
                'repair' => 'Repair Stock',
            ],
        ];
    }

    /**
     * Opening Stock, Closing Stock, dan perubahan selama periode.
     */
    public function getMovementRowsProperty(): LengthAwarePaginator
    {
        $emptyPaginator = fn () => new \Illuminate\Pagination\LengthAwarePaginator(
            collect(),
            0,
            25,
            1,
            ['path' => request()->url()]
        );

        if (
            ! $this->fromDate ||
            ! $this->toDate ||
            $this->fromDate > $this->toDate
        ) {
            return $emptyPaginator();
        }

        $openingSnapshotId = $this->getOpeningSnapshotId();
        $closingSnapshotId = $this->getClosingSnapshotId();

        $snapshotIds = collect([
            $openingSnapshotId,
            $closingSnapshotId,
        ])->filter()->unique()->values()->all();

        if (empty($snapshotIds)) {
            return $emptyPaginator();
        }

        $query = $this->snapshotQuery()
            ->whereIn('ssd.stock_snapshot_id', $snapshotIds)
            ->when(
                $this->filterMonthOrder !== '',
                fn ($query) => $query->where(
                    'po.order_month',
                    $this->filterMonthOrder
                )
            )
            ->when(
                $this->filterPo !== '',
                fn ($query) => $query->where(
                    'po.po_number',
                    $this->filterPo
                )
            )
            ->when(
                $this->filterArticle !== '',
                fn ($query) => $query->where(
                    'a.article_no',
                    $this->filterArticle
                )
            )
            ->when(
                $this->filterColour !== '',
                fn ($query) => $query->where(
                    'ac.colour_name',
                    $this->filterColour
                )
            )
            ->when(
                $this->filterBucket !== '',
                fn ($query) => $query->where(
                    'ssd.bucket',
                    $this->filterBucket
                )
            )
            ->select([
                'pod.purchase_order_id',
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'pod.id as purchase_order_detail_id',
                'i.id as item_id',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
                'ssd.bucket',
            ])
            ->selectRaw(
                'SUM(CASE WHEN ssd.stock_snapshot_id = ? THEN ssd.quantity ELSE 0 END) as opening_stock',
                [$openingSnapshotId ?? 0]
            )
            ->selectRaw(
                'SUM(CASE WHEN ssd.stock_snapshot_id = ? THEN ssd.quantity ELSE 0 END) as closing_stock',
                [$closingSnapshotId ?? 0]
            )
            ->groupBy([
                'pod.purchase_order_id',
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'pod.id',
                'i.id',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
                'ssd.bucket',
            ])
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('i.size')
            ->orderBy('ssd.bucket');

        return $query
            ->paginate(25)
            ->through(function ($row) {
                $row->opening_stock = (int) $row->opening_stock;
                $row->closing_stock = (int) $row->closing_stock;

                $row->net_change =
                    $row->closing_stock - $row->opening_stock;

                $row->increase = max(0, $row->net_change);

                $row->decrease = abs(min(0, $row->net_change));

                return $row;
            });
    }

    public function resetFilters(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();

        $this->filterMonthOrder = '';
        $this->filterPo = '';
        $this->filterArticle = '';
        $this->filterColour = '';
        $this->filterBucket = '';

        $this->resetPage();
    }
}