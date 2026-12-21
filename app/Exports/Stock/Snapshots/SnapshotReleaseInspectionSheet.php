<?php

namespace App\Exports\Stock\Snapshots;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SnapshotReleaseInspectionSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    protected int $snapshotId;

    protected array $sizes = [
        28, 29, 30, 31, 32, 33, 34, 35, 36, 37,
        38, 39, 40, 41, 42, 43, 44, 45, 46, 47,
    ];

    public function __construct(int $snapshotId)
    {
        $this->snapshotId = $snapshotId;
    }

    public function collection(): Collection
    {
        $details = DB::table('stock_snapshot_details as ssd')
            ->join('purchase_order_details as pod', 'ssd.purchase_order_detail_id', '=', 'pod.id')
            ->join('purchase_orders as po', 'pod.purchase_order_id', '=', 'po.id')
            ->join('items as i', 'ssd.item_id', '=', 'i.id')
            ->join('articles as a', 'i.article_id', '=', 'a.id')
            ->join('article_names as an', 'a.article_name_id', '=', 'an.id')
            ->join('article_colours as ac', 'i.article_colour_id', '=', 'ac.id')
            ->where('ssd.stock_snapshot_id', $this->snapshotId)
            ->where('ssd.bucket', 'release_inspection')
            ->selectRaw('
                po.po_number,
                po.order_month,
                po.order_year,
                a.article_no,
                an.article_name as article_name,
                ac.colour_name,
                i.size,
                SUM(ssd.quantity) as quantity
            ')
            ->groupBy(
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size'
            )
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->get();

        $grouped = $details->groupBy(function ($row) {
            return implode('|', [
                $row->po_number,
                $row->order_month,
                $row->order_year,
                $row->article_no,
                $row->article_name,
                $row->colour_name,
            ]);
        });

        return $grouped->map(function ($rows) {
            $first = $rows->first();

            $result = [
                'PO Number' => $first->po_number,
                'Month Order' => $first->order_month . ' ' . $first->order_year,
                'Article No.' => $first->article_no,
                'Article Name' => $first->article_name,
                'Colour' => $first->colour_name,
            ];

            $total = 0;

            foreach ($this->sizes as $size) {
                $quantity = (int) $rows
                    ->where('size', (string) $size)
                    ->sum('quantity');

                $result[$size] = $quantity;
                $total += $quantity;
            }

            $result['TTL'] = $total;

            return $result;
        })->values();
    }

    public function headings(): array
    {
        return array_merge(
            [
                'PO Number',
                'Month Order',
                'Article No.',
                'Article Name',
                'Colour',
            ],
            $this->sizes,
            ['TTL']
        );
    }

    public function title(): string 
    {
        return 'Release Inspection';
    }
}
