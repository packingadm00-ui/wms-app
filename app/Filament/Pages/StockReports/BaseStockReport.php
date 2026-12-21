<?php

namespace App\Filament\Pages\StockReports;

use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Livewire\WithPagination;

abstract class BaseStockReport extends Page
{
    use WithPagination;
    protected string $view = 'filament.pages.stock-reports.report';
    protected static bool $shouldRegisterNavigation = false;
    protected static string $reportKey = '';
    protected static string $reportTitle = 'Stock Report';
    protected static string $reportDescription = '';

    public string $fromDate = '';
    public string $toDate = '';

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updated($property): void
    {
        if (in_array($property, ['fromDate', 'toDate'], true)) {
            $this->resetPage();
        }
    }

    protected function stockBase()
    {
        return DB::table('stock_ledger_entries as sle')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'sle.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'sle.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id');
    }

    protected function balances()
    {
        return DB::table('stock_ledger_entries')
            ->select('purchase_order_detail_id', 'item_id')
            ->selectRaw("SUM(CASE WHEN bucket = 'ready_inspection' THEN quantity ELSE 0 END) AS ready_qty")
            ->selectRaw("SUM(CASE WHEN bucket = 'release_inspection' THEN quantity ELSE 0 END) AS release_qty")
            ->selectRaw("SUM(CASE WHEN bucket = 'repair' THEN quantity ELSE 0 END) AS repair_qty")
            ->groupBy('purchase_order_detail_id', 'item_id');
    }

    public function getRowsProperty(): Collection
    {
        $key = static::$reportKey;
        $balances = $this->balances();

        if ($key === 'comparison') {
            $ids = DB::table('stock_snapshots')->orderByDesc('snapshot_date')->orderByDesc('snapshot_time')->orderByDesc('id')->limit(2)->pluck('id');
            if ($ids->count() < 2) return collect();
            $newId = (int) $ids[0]; $oldId = (int) $ids[1];
            $old = DB::table('stock_snapshot_details')->where('stock_snapshot_id', $oldId)->select('purchase_order_detail_id','item_id','bucket','quantity');
            return DB::table('stock_snapshot_details as n')
                ->leftJoinSub($old, 'o', function ($join) { $join->on('o.purchase_order_detail_id','=','n.purchase_order_detail_id')->on('o.item_id','=','n.item_id')->on('o.bucket','=','n.bucket'); })
                ->join('items as i','i.id','=','n.item_id')->leftJoin('articles as a','a.id','=','i.article_id')->leftJoin('article_colours as ac','ac.id','=','i.article_colour_id')
                ->where('n.stock_snapshot_id',$newId)
                ->select('a.article_no','ac.colour_name','i.size','n.bucket','n.quantity as current_qty',DB::raw('COALESCE(o.quantity,0) as previous_qty'),DB::raw('(n.quantity-COALESCE(o.quantity,0)) as variance'))
                ->get();
        }

        if ($key === 'aging') {
            return $this->stockBase()->joinSub($balances, 'b', function($j){$j->on('b.purchase_order_detail_id','=','pod.id')->on('b.item_id','=','i.id');})
                ->whereRaw('(COALESCE(b.ready_qty,0)+COALESCE(b.release_qty,0)+COALESCE(b.repair_qty,0)) <> 0')
                ->select('po.po_number','po.po_date','a.article_no','ac.colour_name','i.size',DB::raw('(COALESCE(b.ready_qty,0)+COALESCE(b.release_qty,0)+COALESCE(b.repair_qty,0)) as stock_qty'),DB::raw('DATEDIFF(CURDATE(), po.po_date) as age_days'))
                ->orderByDesc('age_days')->get();
        }

        if (in_array($key, ['availability','fulfillment','shortage','by_po','by_article'], true)) {
            $q = $this->stockBase()->leftJoinSub($balances, 'b', function($j){$j->on('b.purchase_order_detail_id','=','pod.id')->on('b.item_id','=','i.id');});
            if ($key === 'availability') {
                return $q->select('po.po_number','a.article_no','an.article_name','ac.colour_name','i.size','pod.quantity as ordered_qty',DB::raw('COALESCE(b.ready_qty,0) as ready_qty'),DB::raw('COALESCE(b.release_qty,0) as release_qty'),DB::raw('COALESCE(b.repair_qty,0) as repair_qty'))
                    ->orderBy('po.po_number')->orderBy('a.article_no')->orderBy('i.size')->get();
            }
            if ($key === 'fulfillment' || $key === 'shortage') {
                $q->select('po.po_number','po.etd','a.article_no','ac.colour_name','i.size','pod.quantity as ordered_qty',DB::raw('COALESCE(b.release_qty,0) as release_qty'),DB::raw('GREATEST(pod.quantity-COALESCE(b.release_qty,0),0) as shortage_qty'),DB::raw('ROUND(LEAST(COALESCE(b.release_qty,0)/NULLIF(pod.quantity,0)*100,100),1) as fulfillment_pct'));
                if ($key === 'shortage') $q->whereRaw('pod.quantity > COALESCE(b.release_qty,0)');
                return $q->orderBy('po.etd')->orderBy('po.po_number')->get();
            }
            if ($key === 'by_po') return $q->select('po.po_number','po.etd',DB::raw('SUM(pod.quantity) as ordered_qty'),DB::raw('SUM(COALESCE(b.release_qty,0)) as release_qty'),DB::raw('SUM(COALESCE(b.ready_qty,0)) as ready_qty'),DB::raw('SUM(COALESCE(b.repair_qty,0)) as repair_qty'))->groupBy('po.id','po.po_number','po.etd')->orderBy('po.etd')->get();
            return $q->select('a.article_no','an.article_name','ac.colour_name',DB::raw('SUM(pod.quantity) as ordered_qty'),DB::raw('SUM(COALESCE(b.release_qty,0)) as release_qty'),DB::raw('SUM(COALESCE(b.ready_qty,0)) as ready_qty'),DB::raw('SUM(COALESCE(b.repair_qty,0)) as repair_qty'))->groupBy('a.id','a.article_no','an.article_name','ac.id','ac.colour_name')->orderBy('a.article_no')->get();
        }

        if ($key === 'inspection') {
            return DB::table('inspection_details as idt')->join('inspection_documents as idoc','idoc.id','=','idt.inspection_document_id')->join('allocation_details as ad','ad.id','=','idt.allocation_detail_id')->join('purchase_order_details as pod','pod.id','=','ad.purchase_order_detail_id')->join('purchase_orders as po','po.id','=','pod.purchase_order_id')->join('items as i','i.id','=','ad.item_id')->leftJoin('articles as a','a.id','=','i.article_id')->leftJoin('article_colours as ac','ac.id','=','i.article_colour_id')->whereBetween('idoc.inspection_date',[$this->fromDate,$this->toDate])->select('idoc.inspection_date','po.po_number','a.article_no','ac.colour_name','i.size','ad.quantity as allocated_qty',DB::raw('(ad.quantity-idt.bongkar_qty-idt.b_grade_qty-idt.inspect_100_qty) as pass_qty'),'idt.bongkar_qty','idt.b_grade_qty','idt.inspect_100_qty','idoc.status')->orderByDesc('idoc.inspection_date')->get();
        }

        if ($key === 'repair') {
            return $this->stockBase()->where('sle.bucket','repair')->select('po.po_number','a.article_no','ac.colour_name','i.size',DB::raw('SUM(sle.quantity) as repair_qty'))->groupBy('po.po_number','a.article_no','ac.colour_name','i.size')->havingRaw('SUM(sle.quantity) <> 0')->orderBy('po.po_number')->get();
        }

        if ($key === 'discrepancy') {
            $latest = DB::table('stock_snapshots')->orderByDesc('snapshot_date')->orderByDesc('snapshot_time')->orderByDesc('id')->value('id');
            if (!$latest) return collect();
            $snap = DB::table('stock_snapshot_details')->where('stock_snapshot_id',$latest)->select('purchase_order_detail_id','item_id')->selectRaw('SUM(quantity) as snapshot_qty')->groupBy('purchase_order_detail_id','item_id');
            return DB::table('stock_ledger_entries as sle')->joinSub($balances,'b',function($j){$j->on('b.purchase_order_detail_id','=','sle.purchase_order_detail_id')->on('b.item_id','=','sle.item_id');})->leftJoinSub($snap,'s',function($j){$j->on('s.purchase_order_detail_id','=','sle.purchase_order_detail_id')->on('s.item_id','=','sle.item_id');})->join('items as i','i.id','=','sle.item_id')->leftJoin('articles as a','a.id','=','i.article_id')->leftJoin('article_colours as ac','ac.id','=','i.article_colour_id')->select('a.article_no','ac.colour_name','i.size',DB::raw('(COALESCE(b.ready_qty,0)+COALESCE(b.release_qty,0)+COALESCE(b.repair_qty,0)) as ledger_qty'),DB::raw('COALESCE(s.snapshot_qty,0) as snapshot_qty'),DB::raw('((COALESCE(b.ready_qty,0)+COALESCE(b.release_qty,0)+COALESCE(b.repair_qty,0))-COALESCE(s.snapshot_qty,0)) as variance'))->groupBy('sle.purchase_order_detail_id','sle.item_id','a.article_no','ac.colour_name','i.size','b.ready_qty','b.release_qty','b.repair_qty','s.snapshot_qty')->get();
        }

        if ($key === 'location') return collect();
        return collect();
    }

    public function getReportTitleProperty(): string { return static::$reportTitle; }
    public function getReportDescriptionProperty(): string { return static::$reportDescription; }
    public function getIsLocationReportProperty(): bool { return static::$reportKey === 'location'; }
    public function getIsDateFilteredReportProperty(): bool { return static::$reportKey === 'inspection'; }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->rows;
        $filename = str_replace(' ', '_', strtolower(static::$reportTitle)) . '.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($rows->isNotEmpty()) {
                fputcsv($out, array_keys((array) $rows->first()));
                foreach ($rows as $row) fputcsv($out, (array) $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
