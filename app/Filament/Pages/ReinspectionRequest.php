<?php

namespace App\Filament\Pages;

use App\Services\ReinspectionService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinspectionRequest extends Page
{
    protected string $view = 'filament.pages.reinspection-request';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Form Pengajuan Re-Inspection';
    protected static ?string $slug = 'repair-stock/reinspection-request';

    public int $purchase_order_id;
    public int $article_id;
    public int $colour_id;
    public string $repair_type = 'bongkar';
    public array $requestQty = [];
    public string $requestNotes = '';

    public function mount(): void
    {
        $this->purchase_order_id = (int) request()->query('purchase_order_id');
        $this->article_id = (int) request()->query('article_id');
        $this->colour_id = (int) request()->query('colour_id');
        $this->repair_type = (string) request()->query('repair_type', 'bongkar');
        abort_unless(in_array($this->repair_type, ['bongkar', 'b_grade', 'inspect_100'], true), 404);

        abort_unless($this->purchase_order_id && $this->article_id && $this->colour_id, 404);
        $this->requestQty = array_fill_keys(range(28, 47), 0);
        abort_if($this->matrixRows->isEmpty(), 404);
    }

    public function getMatrixRowsProperty()
    {
        $pending = DB::table('reinspection_details as rd')
            ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
            ->select('rd.allocation_detail_id')
            ->selectRaw('SUM(rd.requested_qty) as pending_qty')
            ->where('rd.repair_type', $this->repair_type)
            ->where('doc.status', 'Draft')
            ->groupBy('rd.allocation_detail_id');

        return DB::table('stock_ledger_entries as ledger')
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
            ->leftJoinSub($pending, 'pending', fn ($join) => $join->on('pending.allocation_detail_id', '=', 'ad.id'))
            ->where('ledger.bucket', 'repair')
            ->whereRaw((['bongkar' => 'inspd.bongkar_qty', 'b_grade' => 'inspd.b_grade_qty', 'inspect_100' => 'inspd.inspect_100_qty'][$this->repair_type]) . ' > 0')
            ->where('po.id', $this->purchase_order_id)
            ->where('a.id', $this->article_id)
            ->where('ac.id', $this->colour_id)
            ->select('ad.id as allocation_detail_id', 'i.size')
            ->selectRaw('MAX(' . (['bongkar' => 'inspd.bongkar_qty', 'b_grade' => 'inspd.b_grade_qty', 'inspect_100' => 'inspd.inspect_100_qty'][$this->repair_type]) . ') as repair_qty')
            ->selectRaw('COALESCE(pending.pending_qty, 0) as pending_qty')
            ->groupBy('ad.id', 'i.size', 'pending.pending_qty', 'inspd.id')
            ->havingRaw('SUM(ledger.quantity) > 0')
            ->orderBy('i.size')
            ->get();
    }

    public function getHeaderProperty(): object
    {
        return DB::table('purchase_orders as po')
            ->join('purchase_order_details as pod', 'pod.purchase_order_id', '=', 'po.id')
            ->join('items as i', 'i.id', '=', 'pod.item_id')
            ->join('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->where('po.id', $this->purchase_order_id)
            ->where('a.id', $this->article_id)
            ->where('ac.id', $this->colour_id)
            ->select('po.po_number', 'po.order_month', 'po.order_year', 'a.article_no', 'an.article_name', 'ac.colour_name')
            ->firstOrFail();
    }

    public function getSizeSummaryProperty(): array
    {
        $summary = [];
        foreach (range(28, 47) as $size) {
            $rows = $this->matrixRows->where('size', $size);
            $repair = (int) $rows->sum('repair_qty');
            $pending = (int) $rows->sum('pending_qty');
            $summary[$size] = [
                'repair' => $repair,
                'pending' => min($repair, $pending),
                'available' => max(0, $repair - $pending),
            ];
        }
        return $summary;
    }

    public function getRepairTypeLabelProperty(): string
    {
        return ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'][$this->repair_type] ?? 'REPAIR';
    }

    public function getTotalRequestedProperty(): int
    {
        return (int) collect($this->requestQty)->sum();
    }

    public function submit(): void
    {
        $summary = $this->sizeSummary;
        $allocations = [];

        foreach (range(28, 47) as $size) {
            $qty = filter_var($this->requestQty[$size] ?? 0, FILTER_VALIDATE_INT);
            if ($qty === false || $qty < 0 || $qty > $summary[$size]['available']) {
                throw ValidationException::withMessages([
                    "requestQty.{$size}" => "Qty size {$size} tidak valid atau melebihi Available.",
                ]);
            }

            $remaining = (int) $qty;
            if ($remaining === 0) continue;

            foreach ($this->matrixRows->where('size', $size) as $source) {
                $sourceAvailable = max(0, (int) $source->repair_qty - (int) $source->pending_qty);
                $take = min($remaining, $sourceAvailable);
                if ($take > 0) {
                    $id = (int) $source->allocation_detail_id;
                    $allocations[$id] = ($allocations[$id] ?? 0) + $take;
                    $remaining -= $take;
                }
                if ($remaining === 0) break;
            }
        }

        if (!$allocations) {
            Notification::make()->title('Masukkan quantity pengajuan minimal satu size.')->warning()->send();
            return;
        }

        $doc = app(ReinspectionService::class)->submit($allocations, $this->repair_type, $this->requestNotes ?: null, auth()->id());

        Notification::make()->title('Pengajuan Re-Inspection berhasil dibuat')
            ->body($doc->reinspection_no . ' — Draft')->success()->send();

        $this->redirect(RepairStock::getUrl());
    }

    public function backToRepairStock(): void
    {
        $this->redirect(RepairStock::getUrl());
    }
}
