<?php

namespace App\Exports\Stock\Sheets;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReleaseInspectionSheet implements FromArray, WithHeadings, WithTitle, WithEvents
{
    protected array $sizes;
    protected array $rows = [];
    protected array $grandTotals = [];
    protected int $grandTotal = 0;

    public function __construct()
    {
        $this->sizes = range(28, 47);
        $this->grandTotals = array_fill_keys($this->sizes, 0);

        $this->buildRows();
    }

    protected function formatMonthOrder($month, $year): string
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

    protected function buildRows(): void
    {
        $records = DB::table('stock_ledger_entries as ledger')
            ->join(
                'purchase_order_details as pod',
                'pod.id',
                '=',
                'ledger.purchase_order_detail_id'
            )
            ->join(
                'purchase_orders as po',
                'po.id',
                '=',
                'pod.purchase_order_id'
            )
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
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
            )
            ->where('ledger.bucket', 'release_inspection')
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
            ->havingRaw('SUM(ledger.quantity) <> 0')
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
                $grouped[$key] = [
                    'po_number' => $record->po_number,
                    'order_month' => $record->order_month,
                    'order_year' => $record->order_year,
                    'article_name' => $record->article_name,
                    'article_no' => $record->article_no,
                    'colour_name' => $record->colour_name,
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $record->size;
            $quantity = (int) $record->stock_qty;

            if (array_key_exists($size, $grouped[$key]['sizes'])) {
                $grouped[$key]['sizes'][$size] += $quantity;
                $grouped[$key]['total'] += $quantity;

                $this->grandTotals[$size] += $quantity;
                $this->grandTotal += $quantity;
            }
        }

        foreach ($grouped as $row) {
            $sizeValues = [];

            foreach ($this->sizes as $size) {
                $quantity = $row['sizes'][$size] ?? 0;
                $sizeValues[] = $quantity ?: '—';
            }

            $this->rows[] = [
                $row['article_name'] ?? '-',
                $row['colour_name'] ?? '-',
                $row['article_no'] ?? '-',
                $row['po_number'] ?? '-',
                $this->formatMonthOrder(
                    $row['order_month'],
                    $row['order_year']
                ),
                ...$sizeValues,
                $row['total'],
            ];
        }
    }

    public function array(): array
    {
        $sizeValues = [];

        foreach ($this->sizes as $size) {
            $quantity = $this->grandTotals[$size] ?? 0;
            $sizeValues[] = $quantity ?: '—';
        }

        $rows = $this->rows;

        $rows[] = [
            'GRAND TOTAL',
            '',
            '',
            '',
            '',
            ...$sizeValues,
            $this->grandTotal,
        ];

        return $rows;
    }

    public function headings(): array
    {
        return [
            'ARTICLE',
            'COLOUR',
            'ARTICLE NO',
            'PO NUMBER',
            'MONTH ORDER',
            ...$this->sizes,
            'TOTAL',
        ];
    }

    public function title(): string
    {
        return 'Release Inspection';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                $sheet->freezePane('F2');
                $sheet->setAutoFilter("A1:Z{$lastRow}");

                $sheet->getStyle("A1:Z{$lastRow}")
                    ->getFont()
                    ->setName('Arial')
                    ->setSize(10);

                $sheet->getStyle("A1:Z{$lastRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                $sheet->getStyle('A1:Z1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '548235'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                $sheet->getStyle("A{$lastRow}:Z{$lastRow}")
                    ->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'E2F0D9'],
                        ],
                    ]);

                $sheet->getColumnDimension('A')->setWidth(28);
                $sheet->getColumnDimension('B')->setWidth(20);
                $sheet->getColumnDimension('C')->setWidth(18);
                $sheet->getColumnDimension('D')->setWidth(22);
                $sheet->getColumnDimension('E')->setWidth(16);

                foreach (range('F', 'Y') as $column) {
                    $sheet->getColumnDimension($column)->setWidth(8);
                }

                $sheet->getColumnDimension('Z')->setWidth(13);
            },
        ];
    }
}
