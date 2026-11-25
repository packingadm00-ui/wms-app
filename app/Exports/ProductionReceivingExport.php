<?php

namespace App\Exports;

use App\Models\ProductionReceipt;
use App\Models\ProductionReceiptDetail;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;




class ProductionReceivingExport implements FromArray, WithTitle, ShouldAutoSize, WithStyles
{
    protected ProductionReceipt $receipt;

    public function __construct(int $receiptId)
    {
        $this->receipt = ProductionReceipt::findOrFail($receiptId);
    }

    public function array(): array
    {
        $details = ProductionReceiptDetail::with([
            'item.article.brand',
            'item.article.articleName',
            'item.articleColour',
        ])
            ->where('production_receipt_id', $this->receipt->id)
            ->get();

        $matrix = [];
        $sizes = [];

        foreach ($details as $detail) {
            $item = $detail->item;
            $article = $item->article;
            $colour = $item->articleColour;

            $key = $article->id . '-' . $colour->id;
            $size = (string) $item->size;
            $quantity = (int) $detail->quantity;

            $sizes[$size] = (int) ($sizes[$size] ?? 0);

            if (!isset($matrix[$key])) {
                $matrix[$key] = [
                    'brand' => $article->brand->brand_name ?? '-',
                    'item' => $article->articleName->article_name ?? '-',
                    'color' => $colour->colour_name ?? '-',
                    'article' => $article->article_no,
                    'sizes' => [],
                    'total' => 0,
                ];
            }

            $matrix[$key]['sizes'][$size] =
                ($matrix[$key]['sizes'][$size] ?? 0) + $quantity;

            $matrix[$key]['total'] += $quantity;
        }

        $sizes = range(28, 47);
        
        $rows = [];

        $rows[] = ['PRODUCTION RECEIVING REPORT'];
        $rows[] = ['Receipt No', $this->receipt->receipt_number];
        $rows[] = ['Production Date', $this->receipt->production_date->format('d/m/Y')];
        $rows[] = ['Line', $this->receipt->line_name];
        $rows[] = ['Hour', substr($this->receipt->hour_period, 0, 5)];
        $rows[] = ['Lori', $this->receipt->lori_number];
        $rows[] = ['Status', $this->receipt->status];
        $rows[] = [];

        $headers = ['BRAND', 'ITEM', 'COLOR', 'ARTICLE NO'];

        foreach ($sizes as $size) {
            $headers[] = $size;
        }

        $headers[] = 'TOTAL';

        $rows[] = $headers;

        $grandTotal = 0;
        $sizeTotals = array_fill_keys($sizes, 0);

        foreach ($matrix as $row) {
            $excelRow = [
                $row['brand'],
                $row['item'],
                $row['color'],
                $row['article'],
            ];

            foreach ($sizes as $size) {
                $qty = (int) ($row['sizes'][$size] ?? 0);

                $excelRow[] = $qty;
                $sizeTotals[$size] += $qty;
            }

            $excelRow[] = $row['total'];

            $grandTotal += $row['total'];

            $rows[] = $excelRow;
        }

        $totalRow = ['', '', '', 'GRAND TOTAL'];

        foreach ($sizes as $size) {
            $totalRow[] = $sizeTotals[$size];
        }

        $totalRow[] = $grandTotal;

        $rows[] = $totalRow;

        return $rows;
    }

    public function title(): string
    {
        return 'Receiving Matrix';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 16,
                ],
            ],
            9 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '1F4E78'],
                ],
            ],
        ];
    }
}
