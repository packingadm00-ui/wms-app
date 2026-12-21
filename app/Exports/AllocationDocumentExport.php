<?php

namespace App\Exports;

use App\Models\AllocationDocument;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AllocationDocumentExport implements FromArray, WithEvents, WithTitle
{
    protected AllocationDocument $document;

    protected array $rows = [];

    protected array $brandRows = [];

    protected array $headerRows = [];

    protected array $subtotalRows = [];

    protected int $grandTotalRow = 0;

    protected array $sizes;

    protected string $lastColumn = 'X';

    public function __construct(AllocationDocument $document)
    {
        $this->document = $document;

        // Matrix Size 28 sampai 46.
        $this->sizes = range(28, 46);

        $this->buildReport();
    }

    protected function buildReport(): void
    {
        $this->rows = [];

        // Informasi dokumen.
        $this->rows[] = ['PO ALLOCATION DETAIL'];
        $this->rows[] = [
            'ALLOCATION DOCUMENT NO.',
            $this->document->allocation_number,
        ];
        $this->rows[] = [
            'ALLOCATION DATE',
            $this->document->allocation_date
                ? $this->document->allocation_date->format('d-m-Y')
                : '-',
        ];
        $this->rows[] = [
            'POSTED DATE',
            $this->document->posted_at
                ? $this->document->posted_at->format('d-m-Y H:i')
                : '-',
        ];
        $this->rows[] = [
            'STATUS',
            $this->document->status,
        ];

        $records = DB::table('allocation_details as ad')
            ->join(
                'purchase_order_details as pod',
                'ad.purchase_order_detail_id',
                '=',
                'pod.id'
            )
            ->join(
                'purchase_orders as po',
                'pod.purchase_order_id',
                '=',
                'po.id'
            )
            ->join('items as i', 'ad.item_id', '=', 'i.id')
            ->join('articles as a', 'i.article_id', '=', 'a.id')
            ->leftJoin(
                'article_names as an',
                'a.article_name_id',
                '=',
                'an.id'
            )
            ->leftJoin('brands as b', 'a.brand_id', '=', 'b.id')
            ->leftJoin(
                'article_colours as ac',
                'i.article_colour_id',
                '=',
                'ac.id'
            )
            ->where('ad.allocation_document_id', $this->document->id)
            ->whereIn('i.size', $this->sizes)
            ->select([
                'b.id as brand_id',
                'b.brand_code',
                'b.brand_name',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'po.po_number',
                'i.size',
            ])
            ->selectRaw('SUM(ad.quantity) as allocated_quantity')
            ->groupBy([
                'b.id',
                'b.brand_code',
                'b.brand_name',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'po.po_number',
                'i.size',
            ])
            ->orderBy('b.brand_name')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('po.po_number')
            ->orderBy('i.size')
            ->get();

        $grouped = [];

        foreach ($records as $record) {
            $brandKey = $record->brand_id ?? 0;

            if (! isset($grouped[$brandKey])) {
                $grouped[$brandKey] = [
                    'brand_code' => $record->brand_code ?? '-',
                    'brand_name' => $record->brand_name ?? 'No Brand',
                    'rows' => [],
                    'size_totals' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $key = implode('|', [
                $record->article_no ?? '',
                $record->colour_name ?? '',
                $record->po_number ?? '',
            ]);

            if (! isset($grouped[$brandKey]['rows'][$key])) {
                $grouped[$brandKey]['rows'][$key] = [
                    'article_name' => $record->article_name ?? '-',
                    'article_no' => $record->article_no ?? '-',
                    'colour_name' => $record->colour_name ?? '-',
                    'po_number' => $record->po_number ?? '-',
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $record->size;
            $quantity = (int) $record->allocated_quantity;

            if (array_key_exists($size, $grouped[$brandKey]['rows'][$key]['sizes'])) {
                $grouped[$brandKey]['rows'][$key]['sizes'][$size] += $quantity;
                $grouped[$brandKey]['size_totals'][$size] += $quantity;
            }

            $grouped[$brandKey]['rows'][$key]['total'] += $quantity;
            $grouped[$brandKey]['total'] += $quantity;
        }

        // Grand total per size.
        $grandSizeTotals = array_fill_keys($this->sizes, 0);
        $grandTotal = 0;

        foreach ($grouped as $group) {
            $this->rows[] = [
                'BRAND: ' . $group['brand_code'] . ' - ' . $group['brand_name'],
                ...array_fill(0, count($this->sizes) + 4, ''),
            ];

            $this->brandRows[] = count($this->rows);

            $this->rows[] = [
                'ARTICLE',
                'NO ART',
                'COLOUR',
                'NO ORDER',
                ...$this->sizes,
                'TOTAL',
            ];

            $this->headerRows[] = count($this->rows);

            foreach ($group['rows'] as $row) {
                $sizeValues = [];

                foreach ($this->sizes as $size) {
                    $quantity = $row['sizes'][$size] ?? 0;
                    $sizeValues[] = $quantity ?: '—';
                }

                $this->rows[] = [
                    $row['article_name'],
                    $row['article_no'],
                    $row['colour_name'],
                    $row['po_number'],
                    ...$sizeValues,
                    $row['total'],
                ];
            }

            $subtotalValues = [];

            foreach ($this->sizes as $size) {
                $quantity = $group['size_totals'][$size] ?? 0;
                $subtotalValues[] = $quantity ?: '—';

                $grandSizeTotals[$size] += $quantity;
            }

            $this->rows[] = [
                'SUBTOTAL ' . $group['brand_name'],
                '',
                '',
                '',
                ...$subtotalValues,
                $group['total'],
            ];

            $this->subtotalRows[] = count($this->rows);

            $grandTotal += $group['total'];

            // Baris kosong antar Brand.
            $this->rows[] = array_fill(0, 24, '');
        }

        // Grand Total.
        $this->rows[] = [
            'GRAND TOTAL',
            '',
            '',
            '',
            ...array_map(
                fn ($size) => $grandSizeTotals[$size] ?: '—',
                $this->sizes
            ),
            $grandTotal,
        ];

        $this->grandTotalRow = count($this->rows);
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return 'Allocation Detail';
    }

    public function registerEvents(): array
    {
        $brandRows = $this->brandRows;
        $headerRows = $this->headerRows;
        $subtotalRows = $this->subtotalRows;
        $grandTotalRow = $this->grandTotalRow;
        $lastColumn = $this->lastColumn;

        return [
            AfterSheet::class => function (AfterSheet $event) use (
                $brandRows,
                $headerRows,
                $subtotalRows,
                $grandTotalRow,
                $lastColumn
            ): void {
                $sheet = $event->sheet->getDelegate();

                $lastRow = $sheet->getHighestRow();

                $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
                    ->getFont()
                    ->setName('Arial')
                    ->setSize(10);

                $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                // Judul laporan.
                $sheet->mergeCells("A1:{$lastColumn}1");

                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F4E78'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                // Informasi dokumen.
                $sheet->getStyle('A2:B5')->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                // Judul Brand.
                foreach ($brandRows as $row) {
                    $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");

                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
                        ->applyFromArray([
                            'font' => [
                                'bold' => true,
                                'color' => ['rgb' => 'FFFFFF'],
                            ],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => '305496'],
                            ],
                        ]);

                    $sheet->getRowDimension($row)->setRowHeight(22);
                }

                // Header matrix.
                foreach ($headerRows as $row) {
                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
                        ->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'D9EAF7'],
                            ],
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_CENTER,
                            ],
                        ]);
                }

                // Subtotal Brand.
                foreach ($subtotalRows as $row) {
                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
                        ->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'E2F0D9'],
                            ],
                        ]);
                }

                // Grand Total.
                $sheet->getStyle("A{$grandTotalRow}:{$lastColumn}{$grandTotalRow}")
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FFFFFF'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '1F4E78'],
                        ],
                    ]);

                // Border tabel.
                $sheet->getStyle("A1:{$lastColumn}{$grandTotalRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Lebar kolom identitas.
                $sheet->getColumnDimension('A')->setWidth(25);
                $sheet->getColumnDimension('B')->setWidth(16);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(20);

                // Lebar kolom Size 28-46.
                foreach (range('E', 'W') as $column) {
                    $sheet->getColumnDimension($column)->setWidth(8);
                }

                $sheet->getColumnDimension('X')->setWidth(13);

                // Freeze panel di area data.
                $sheet->freezePane('E7');
            },
        ];
    }
}
