<?php

namespace App\Filament\Pages;

use App\Services\ReinspectionService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepairStock extends Page
{
    protected string $view = 'filament.pages.repair-stock';

    protected static ?string $navigationLabel = 'Repair Stock';
    protected static ?string $title = 'Repair Stock';
    protected static string|\UnitEnum|null $navigationGroup = 'Stock';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?int $navigationSort = 5;
    protected static ?string $slug = 'repair-stock';

    public string $search = '';
    public string $monthOrderFilter = '';
    public string $poFilter = '';
    public string $articleFilter = '';
    public string $colourFilter = '';
    public string $activeTab = 'all';


    public function getSizesProperty(): array
    {
        return range(28, 47);
    }

    private function sourceQuery(): Builder
    {
        $typeColumn = ['bongkar' => 'inspd.bongkar_qty', 'b_grade' => 'inspd.b_grade_qty', 'inspect_100' => 'inspd.inspect_100_qty'][$this->activeTab] ?? null;

        $pending = DB::table('reinspection_details as rd')
            ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
            ->select('rd.allocation_detail_id')
            ->selectRaw('SUM(rd.requested_qty) as pending_qty')
            ->when($this->activeTab !== 'all', fn ($q) => $q->where('rd.repair_type', $this->activeTab))
            ->where('doc.status', 'Draft')
            ->groupBy('rd.allocation_detail_id');

        $completedPass = DB::table('reinspection_details as rd')
            ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
            ->select('rd.allocation_detail_id')
            ->selectRaw('SUM(COALESCE(rd.pass_qty, 0)) as pass_qty')
            ->when($this->activeTab !== 'all', fn ($q) => $q->where('rd.repair_type', $this->activeTab))
            ->where('doc.status', 'Completed')
            ->groupBy('rd.allocation_detail_id');

        $query = DB::table('stock_ledger_entries as ledger')
            ->join('allocation_details as ad', 'ad.id', '=', 'ledger.allocation_detail_id')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ad.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->join('inspection_details as inspd', 'inspd.allocation_detail_id', '=', 'ad.id')
            ->join('inspection_documents as inspdoc', function ($join) {
                $join->on('inspdoc.id', '=', 'inspd.inspection_document_id')->where('inspdoc.status', '=', 'Completed');
            })
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->leftJoinSub($pending, 'pending', function ($join) {
                $join->on('pending.allocation_detail_id', '=', 'ad.id');
            })
            ->leftJoinSub($completedPass, 'completed_pass', function ($join) {
                $join->on('completed_pass.allocation_detail_id', '=', 'ad.id');
            })
            ->where('ledger.bucket', 'repair')
            ->when($typeColumn, fn ($q) => $q->whereRaw($typeColumn . ' > 0'))
            ->select([
                'ad.id as allocation_detail_id',
                'ad.purchase_order_detail_id',
                'po.id as purchase_order_id',
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'i.id as item_id',
                'i.size',
                'a.id as article_id',
                'a.article_no',
                'an.article_name',
                'ac.id as colour_id',
                'ac.colour_name',
            ])
            ->when($typeColumn, fn ($q) => $q->selectRaw('GREATEST(0, MAX(' . $typeColumn . ') - COALESCE(completed_pass.pass_qty, 0)) as repair_qty'), fn ($q) => $q->selectRaw('SUM(ledger.quantity) as repair_qty'))
            ->selectRaw('COALESCE(pending.pending_qty, 0) as pending_qty')
            ->groupBy(
                'ad.id',
                'ad.purchase_order_detail_id',
                'po.id',
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'i.id',
                'i.size',
                'a.id',
                'a.article_no',
                'an.article_name',
                'ac.id',
                'ac.colour_name',
                'pending.pending_qty',
                'completed_pass.pass_qty',
                'inspd.id',
                'inspd.bongkar_qty',
                'inspd.b_grade_qty',
                'inspd.inspect_100_qty'
            )
            ->havingRaw('SUM(ledger.quantity) > 0');

        $search = trim($this->search);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function (Builder $where) use ($like) {
                $where->where('po.po_number', 'like', $like)
                    ->orWhere('a.article_no', 'like', $like)
                    ->orWhere('an.article_name', 'like', $like)
                    ->orWhere('ac.colour_name', 'like', $like);
            });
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

        $monthTerm = strtoupper(trim($this->monthOrderFilter));
        if ($monthTerm !== '') {
            $parts = preg_split('/\s+/', $monthTerm);
            $monthToken = $parts[0] ?? '';
            $yearToken = $parts[1] ?? '';
            $monthNumber = null;

            if (preg_match('/^\d{1,2}$/', $monthToken)) {
                $n = (int) $monthToken;
                $monthNumber = ($n >= 1 && $n <= 12) ? $n : null;
            } elseif ($monthToken !== '') {
                try {
                    $monthNumber = Carbon::parse($monthToken . ' 2000')->month;
                } catch (\Throwable $e) {
                    $monthNumber = null;
                }
            }

            if ($monthNumber !== null) {
                $abbr = strtolower(Carbon::create(2000, $monthNumber, 1)->format('M'));
                $query->where(function (Builder $where) use ($monthNumber, $abbr, $yearToken) {
                    $where->where(function (Builder $m) use ($monthNumber, $abbr) {
                        $m->whereRaw('CAST(po.order_month AS UNSIGNED) = ?', [$monthNumber])
                            ->orWhereRaw('LOWER(LEFT(po.order_month, 3)) = ?', [$abbr]);
                    });
                    if (preg_match('/^\d{4}$/', $yearToken)) {
                        $where->where('po.order_year', (int) $yearToken);
                    }
                });
            } else {
                $like = '%' . addcslashes($monthTerm, '%_\\') . '%';
                $query->whereRaw("CONCAT(UPPER(LEFT(po.order_month, 3)), ' ', po.order_year) LIKE ?", [$like]);
            }
        }

        return $query;
    }

    public function getStockRowsProperty()
    {
        $records = $this->sourceQuery()
            ->orderBy('po.po_number')
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('i.size')
            ->orderBy('ad.id')
            ->get();

        $grouped = [];
        foreach ($records as $record) {
            $key = implode('|', [
                $record->purchase_order_id,
                $record->order_month ?? '',
                $record->order_year ?? '',
                $record->article_id ?? '',
                $record->colour_id ?? '',
            ]);

            if (! isset($grouped[$key])) {
                $grouped[$key] = (object) [
                    'key' => $key,
                    'purchase_order_id' => (int) $record->purchase_order_id,
                    'article_id' => (int) $record->article_id,
                    'colour_id' => (int) $record->colour_id,
                    'po_number' => $record->po_number,
                    'order_month' => $record->order_month,
                    'order_year' => $record->order_year,
                    'month_order_label' => $this->formatMonthOrder($record->order_month, $record->order_year),
                    'article_no' => $record->article_no,
                    'article_name' => $record->article_name,
                    'colour_name' => $record->colour_name,
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'repair_total' => 0,
                    'pending_total' => 0,
                    'available_total' => 0,
                    'sources_by_size' => array_fill_keys($this->sizes, []),
                ];
            }

            $size = (int) $record->size;
            if (! array_key_exists($size, $grouped[$key]->sizes)) {
                continue;
            }

            $repair = max(0, (int) $record->repair_qty);
            $pendingQty = max(0, (int) $record->pending_qty);
            $available = max(0, $repair - $pendingQty);

            $grouped[$key]->sizes[$size] += $available;
            $grouped[$key]->repair_total += $repair;
            $grouped[$key]->pending_total += min($repair, $pendingQty);
            $grouped[$key]->available_total += $available;
            $grouped[$key]->sources_by_size[$size][] = [
                'allocation_detail_id' => (int) $record->allocation_detail_id,
                'item_id' => (int) $record->item_id,
                'repair_qty' => $repair,
                'pending_qty' => min($repair, $pendingQty),
                'available_qty' => $available,
            ];
        }

        return collect(array_values($grouped))
            ->filter(fn ($row) => $row->repair_total > 0)
            ->values();
    }

    public function getStockSummaryProperty(): array
    {
        return [
            'repair' => (int) $this->stockRows->sum('repair_total'),
            'pending' => (int) $this->stockRows->sum('pending_total'),
            'available' => (int) $this->stockRows->sum('available_total'),
        ];
    }

    public function createBatchRequest()
    {
        return redirect()->to(ReinspectionBatch::getUrl());
    }

    public function getRecentRequestsProperty()
    {
        return DB::table('reinspection_documents as doc')
            ->leftJoin('reinspection_details as rd', 'rd.reinspection_document_id', '=', 'doc.id')
            ->select('doc.id', 'doc.reinspection_no', 'doc.request_date', 'doc.status', 'doc.notes')
            ->selectRaw("GROUP_CONCAT(DISTINCT rd.repair_type ORDER BY rd.repair_type SEPARATOR ', ') as repair_types")
            ->selectRaw('COALESCE(SUM(rd.requested_qty), 0) as requested_qty')
            ->groupBy('doc.id', 'doc.reinspection_no', 'doc.request_date', 'doc.status', 'doc.notes')
            ->orderByDesc('doc.id')
            ->limit(10)
            ->get();
    }

    public function resetFilters(): void
    {
        $this->activeTab = 'all';
        $this->search = '';
        $this->monthOrderFilter = '';
        $this->poFilter = '';
        $this->articleFilter = '';
        $this->colourFilter = '';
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
}
