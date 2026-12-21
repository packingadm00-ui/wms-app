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
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class RepairStockSheet implements FromArray, WithHeadings, WithTitle, WithEvents
{
    protected array $sizes;
    protected array $rows = [];
    protected array $grandSizes = [];

    protected int $grandRepair = 0;
    protected int $grandPending = 0;
    protected int $grandAvailable = 0;

    protected array $repairTypes = [
        'bongkar' => [
            'label' => 'BONGKAR',
            'column' => 'inspd.bongkar_qty',
        ],
        'b_grade' => [
            'label' => 'B-GRADE',
            'column' => 'inspd.b_grade_qty',
        ],
        'inspect_100' => [
            'label' => 'INSPECT 100%',
            'column' => 'inspd.inspect_100_qty',
        ],
    ];

    public function __construct()
    {
        $this->sizes = range(28, 47);
        $this->grandSizes = array_fill_keys($this->sizes, 0);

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
        foreach ($this->repairTypes as $type => $config) {
            $typeColumn = $config['column'];

            // Reservasi Draft dihitung per jenis repair.
            $pending = DB::table('reinspection_details as rd')
                ->join(
                    'reinspection_documents as doc',
                    'doc.id',
                    '=',
                    'rd.reinspection_document_id'
                )
                ->where('rd.repair_type', $type)
                ->where('doc.status', 'Draft')
                ->select('rd.allocation_detail_id')
                ->selectRaw('SUM(rd.requested_qty) as pending_qty')
                ->groupBy('rd.allocation_detail_id');

            $records = DB::table('stock_ledger_entries as ledger')
                ->join(
                    'allocation_details as ad',
                    'ad.id',
                    '=',
                    'ledger.allocation_detail_id'
                )
                ->join(
                    'purchase_order_details as pod',
                    'pod.id',
                    '=',
                    'ad.purchase_order_detail_id'
                )
                ->join(
                    'purchase_orders as po',
                    'po.id',
                    '=',
                    'pod.purchase_order_id'
                )
                ->join('items as i', 'i.id', '=', 'ledger.item_id')
                ->join(
                    'inspection_details as inspd',
                    'inspd.allocation_detail_id',
                    '=',
                    'ad.id'
                )
                ->join('inspection_documents as inspdoc', function ($join) {
                    $join->on(
                        'inspdoc.id',
                        '=',
                        'inspd.inspection_document_id'
                    )->where('inspdoc.status', '=', 'Completed');
                })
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
                )
                ->leftJoinSub($pending, 'pending', function ($join) {
                    $join->on(
                        'pending.allocation_detail_id',
                        '=',
                        'ad.id'
                    );
                })
                ->where('ledger.bucket', 'repair')
                ->whereRaw($typeColumn . ' > 0')
                ->select([
                    'ad.id as allocation_detail_id',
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
                ->selectRaw('MAX(' . $typeColumn . ') as repair_qty')
                ->selectRaw(
                    'COALESCE(pending.pending_qty, 0) as pending_qty'
                )
                ->groupBy(
                    'ad.id',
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
                    'inspd.id',
                    'inspd.bongkar_qty',
                    'inspd.b_grade_qty',
                    'inspd.inspect_100_qty'
                )
                ->havingRaw('SUM(ledger.quantity) > 0')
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
                $size = (int) $record->size;

                if (! array_key_exists($size, $this->grandSizes)) {
                    continue;
                }

                $key = implode('|', [
                    $record->purchase_order_id,
                    $record->order_month ?? '',
                    $record->order_year ?? '',
                    $record->article_id ?? '',
                    $record->colour_id ?? '',
                ]);

                if (! isset($grouped[$key])) {
                    $grouped[$key] = [
                        'repair_type' => $config['label'],
                        'po_number' => $record->po_number,
                        'order_month' => $record->order_month,
                        'order_year' => $record->order_year,
                        'article_name' => $record->article_name,
                        'article_no' => $record->article_no,
                        'colour_name' => $record->colour_name,
                        'sizes' => array_fill_keys($this->sizes, 0),
                        'repair_total' => 0,
                        'pending_total' => 0,
                        'available_total' => 0,
                    ];
                }

                $repair = max(0, (int) $record->repair_qty);
                $pendingQty = max(0, (int) $record->pending_qty);
                $reserved = min($repair, $pendingQty);
                $available = max(0, $repair - $pendingQty);

                $grouped[$key]['sizes'][$size] += $available;
                $grouped[$key]['repair_total'] += $repair;
                $grouped[$key]['pending_total'] += $reserved;
                $grouped[$key]['available_total'] += $available;
            }

            foreach ($grouped as $row) {
                if ($row['repair_total'] <= 0) {
                    continue;
                }

                $sizeValues = [];

                foreach ($this->sizes as $size) {
                    $quantity = $row['sizes'][$size] ?? 0;

                    $sizeValues[] = $quantity ?: '—';
                    $this->grandSizes[$size] += $quantity;
                }

                $this->rows[] = [
                    $row['repair_type'],
                    $row['po_number'] ?? '-',
                    $this->formatMonthOrder(
                        $row['order_month'],
                        $row['order_year']
                    ),
                    $row['article_name'] ?? '-',
                    $row['article_no'] ?? '-',
                    $row['colour_name'] ?? '-',
                    $row['repair_total'],
                    $row['pending_total'],
                    ...$sizeValues,
                    $row['available_total'],
                ];

                $this->grandRepair += $row['repair_total'];
                $this->grandPending += $row['pending_total'];
                $this->grandAvailable += $row['available_total'];
            }
        }
    }

    public function array(): array
    {
        $sizeValues = [];

        foreach ($this->sizes as $size) {
            $quantity = $this->grandSizes[$size] ?? 0;
            $sizeValues[] = $quantity ?: '—';
        }

        $rows = $this->rows;

        $rows[] = [
            'GRAND TOTAL',
            '',
            '',
            '',
            '',
            '',
            $this->grandRepair,
            $this->grandPending,
            ...$sizeValues,
            $this->grandAvailable,
        ];

        return $rows;
    }

    public function headings(): array
    {
        return [
            'REPAIR TYPE',
            'PO NUMBER',
            'MONTH ORDER',
            'ARTICLE',
            'ARTICLE NO',
            'COLOUR',
            'REPAIR QTY',
            'RESERVED DRAFT',
            ...$this->sizes,
            'AVAILABLE TOTAL',
        ];
    }

    public function title(): string
    {
        return 'Repair Stock';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                $sheet->freezePane('I2');
                $sheet->setAutoFilter("A1:AC{$lastRow}");

                $sheet->getStyle("A1:AC{$lastRow}")
                    ->getFont()
                    ->setName('Arial')
                    ->setSize(10);

                $sheet->getStyle("A1:AC{$lastRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                $sheet->getStyle('A1:AC1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '8064A2'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                $sheet->getStyle("A{$lastRow}:AC{$lastRow}")
                    ->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'E4DFEC'],
                        ],
                    ]);

                $sheet->getColumnDimension('A')->setWidth(18);
                $sheet->getColumnDimension('B')->setWidth(22);
                $sheet->getColumnDimension('C')->setWidth(16);
                $sheet->getColumnDimension('D')->setWidth(28);
                $sheet->getColumnDimension('E')->setWidth(18);
                $sheet->getColumnDimension('F')->setWidth(20);
                $sheet->getColumnDimension('G')->setWidth(14);
                $sheet->getColumnDimension('H')->setWidth(17);

                foreach (range(9, 28) as $columnIndex) {
                    $column = Coordinate::stringFromColumnIndex($columnIndex);
                    $sheet->getColumnDimension($column)->setWidth(8);
                }

                $sheet->getColumnDimension('AC')->setWidth(18);
            },
        ];
    }
}
