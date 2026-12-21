<?php

namespace App\Exports\Stock\Snapshots;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SnapshotStockOverviewSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    protected int $snapshotId;

    public function __construct(int $snapshotId)
    {
        $this->snapshotId = $snapshotId;
    }

    public function collection(): Collection
    {
        return DB::table('stock_snapshot_details as ssd')
            ->join('purchase_order_details as pod', 'ssd.purchase_order_detail_id', '=', 'pod.id')
            ->join('purchase_orders as po', 'pod.purchase_order_id', '=', 'po.id')
            ->join('items as i', 'ssd.item_id', '=', 'i.id')
            ->join('articles as a', 'i.article_id', '=', 'a.id')
            ->join('article_names as an', 'a.article_name_id', '=', 'an.id')
            ->join('article_colours as ac', 'i.article_colour_id', '=', 'ac.id')
            ->where('ssd.stock_snapshot_id', $this->snapshotId)
            ->selectRaw("
                po.po_number,
                po.order_month,
                po.order_year,
                a.article_no,
                an.article_name as article_name,
                ac.colour_name,
                SUM(ssd.quantity) as stock_total,
                SUM(CASE WHEN ssd.bucket = 'ready_inspection' THEN ssd.quantity ELSE 0 END) as ready_inspection,
                SUM(CASE WHEN ssd.bucket = 'release_inspection' THEN ssd.quantity ELSE 0 END) as release_inspection,
                SUM(CASE WHEN ssd.bucket = 'repair' THEN ssd.quantity ELSE 0 END) as repair_stock
            ")
            ->groupBy(
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name'
            )
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->get()
            ->map(function ($row) {
                return [
                    'PO Number' => $row->po_number,
                    'Month Order' => $row->order_month . ' ' . $row->order_year,
                    'Article No.' => $row->article_no,
                    'Article Name' => $row->article_name,
                    'Colour' => $row->colour_name,
                    'Stock Total' => (int) $row->stock_total,
                    'Ready Inspection' => (int) $row->ready_inspection,
                    'Release Inspection' => (int) $row->release_inspection,
                    'Repair Stock' => (int) $row->repair_stock,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'PO Number',
            'Month Order',
            'Article No.',
            'Article Name',
            'Colour',
            'Stock Total',
            'Ready Inspection',
            'Release Inspection',
            'Repair Stock',
        ];
    }

    public function title(): string
    {
        return 'Stock Overview';
    }
}
