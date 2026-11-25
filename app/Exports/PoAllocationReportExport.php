<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PoAllocationReportExport implements FromArray, WithEvents, WithTitle
{
    protected array $rows = [];

    protected array $brandRows = [];

    protected array $headerRows = [];

    protected array $subtotalRows = [];

    protected int $grandTotalRow = 0;

    protected int $lastColumn = 22; // A sampai V

    public function __construct(
        array $reportGroups,
        array $sizes,
        int $grandTotal
    ) {
        $this->rows[] = [
            'ARTICLE',
            'NO ART',
            'COLOUR',
            'NO ORDER',
            ...$sizes,
            'TOTAL',
        ];

        foreach ($reportGroups as $group) {
            // Baris judul Brand.
            $this->rows[] = [
                'BRAND: ' . $group['brand_code'] . ' - ' . $group['brand_name'],
                ...array_fill(0, count($sizes) + 4, ''),
            ];

            $this->brandRows[] = count($this->rows);

            // Header setiap kelompok Brand.
            $this->rows[] = [
                'ARTICLE',
                'NO ART',
                'COLOUR',
                'NO ORDER',
                ...$sizes,
                'TOTAL',
            ];

            $this->headerRows[] = count($this->rows);

            foreach ($group['rows'] as $row) {
                $sizeValues = [];

                foreach ($sizes as $size) {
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

            // Subtotal Brand.
            $subtotalValues = [];

            foreach ($sizes as $size) {
                $quantity = $group['size_totals'][$size] ?? 0;
                $subtotalValues[] = $quantity ?: '—';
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

            // Baris kosong antar Brand.
            $this->rows[] = array_fill(0, $this->lastColumn, '');
        }

        // Grand Total.
        $this->rows[] = [
            'GRAND TOTAL',
            '',
            '',
            '',
            ...array_map(
                fn ($size) => $this->getGrandSizeTotal($reportGroups, $size),
                $sizes
            ),
            $grandTotal,
        ];

        $this->grandTotalRow = count($this->rows);
    }

    protected function getGrandSizeTotal(array $groups, int $size): int|string
    {
        $total = 0;

        foreach ($groups as $group) {
            $total += $group['size_totals'][$size] ?? 0;
        }

        return $total ?: '—';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return 'PO Allocation Report';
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

                $lastColumnLetter = 'V';
                $lastRow = $sheet->getHighestRow();

                // Font dan alignment dasar.
                $sheet->getStyle("A1:{$lastColumnLetter}{$lastRow}")
                    ->getFont()
                    ->setName('Arial')
                    ->setSize(10);

                $sheet->getStyle("A1:{$lastColumnLetter}{$lastRow}")
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                // Header pertama.
                $sheet->getStyle('A1:V1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F4E78'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Baris judul Brand.
                foreach ($brandRows as $row) {
                    $sheet->mergeCells("A{$row}:V{$row}");

                    $sheet->getStyle("A{$row}:V{$row}")->applyFromArray([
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

                // Header setiap Brand.
                foreach ($headerRows as $row) {
                    $sheet->getStyle("A{$row}:V{$row}")->applyFromArray([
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
                    $sheet->getStyle("A{$row}:V{$row}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'E2F0D9'],
                        ],
                    ]);
                }

                // Grand Total.
                $sheet->getStyle("A{$grandTotalRow}:V{$grandTotalRow}")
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

                // Border seluruh tabel.
                $sheet->getStyle("A1:V{$grandTotalRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Lebar kolom identitas.
                $sheet->getColumnDimension('A')->setWidth(25);
                $sheet->getColumnDimension('B')->setWidth(16);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(20);

                // Lebar kolom ukuran.
                foreach (range('E', 'U') as $column) {
                    $sheet->getColumnDimension($column)->setWidth(8);
                }

                $sheet->getColumnDimension('V')->setWidth(13);

                // Alignment kolom ukuran dan total.
                $sheet->getStyle("E1:V{$grandTotalRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Pengaturan cetak.
                $sheet->getPageSetup()
                    ->setOrientation(
                        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
                    );

                $sheet->getPageSetup()
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);

                $sheet->getPageSetup()
                    ->setPaperSize(
                        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4
                    );

                $sheet->getPageMargins()
                    ->setTop(0.4)
                    ->setBottom(0.4)
                    ->setLeft(0.25)
                    ->setRight(0.25);
            },
        ];
    }
}
