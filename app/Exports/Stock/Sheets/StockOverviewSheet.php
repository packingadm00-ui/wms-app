<?php

namespace App\Exports\Stock\Sheets;

use App\Services\StockLedgerService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StockOverviewSheet implements FromArray, WithHeadings, WithTitle, WithEvents
{
    protected string $search;
    protected string $monthOrderFilter;
    protected array $rows = [];
    protected array $totals = [
        'stock_total' => 0,
        'ready_qty' => 0,
        'release_qty' => 0,
        'repair_qty' => 0,
    ];

    public function __construct(
        string $search = '',
        string $monthOrderFilter = ''
    ) {
        $this->search = $search;
        $this->monthOrderFilter = $monthOrderFilter;

        $this->buildRows();
    }

    protected function query(): Builder
    {
        $query = DB::table('stock_ledger_entries as ledger')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ledger.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->select([
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
            ])
            ->selectRaw(
                'SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as ready_qty',
                [StockLedgerService::READY]
            )
            ->selectRaw(
                'SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as release_qty',
                [StockLedgerService::RELEASE]
            )
            ->selectRaw(
                'SUM(CASE WHEN ledger.bucket = ? THEN ledger.quantity ELSE 0 END) as repair_qty',
                [StockLedgerService::REPAIR]
            )
            ->groupBy(
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name'
            );

        $term = trim($this->search);

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';

            $query->where(function (Builder $where) use ($like) {
                $where->where('po.po_number', 'like', $like)
                    ->orWhere('a.article_no', 'like', $like)
                    ->orWhere('an.article_name', 'like', $like)
                    ->orWhere('ac.colour_name', 'like', $like);
            });
        }

        $monthTerm = trim($this->monthOrderFilter);

        if ($monthTerm !== '') {
            $like = '%' . addcslashes($monthTerm, '%_\\') . '%';
            $parts = preg_split('/\s+/', strtoupper($monthTerm));
            $monthToken = $parts[0] ?? '';
            $yearToken = $parts[1] ?? '';

            $monthNumber = null;

            if (preg_match('/^\d{1,2}$/', $monthToken)) {
                $number = (int) $monthToken;
                $monthNumber = ($number >= 1 && $number <= 12)
                    ? $number
                    : null;
            } elseif ($monthToken !== '') {
                try {
                    $monthNumber = Carbon::parse($monthToken . ' 2000')->month;
                } catch (\Throwable $e) {
                    $monthNumber = null;
                }
            }

            if ($monthNumber !== null) {
                $monthAbbr = strtolower(
                    Carbon::create(2000, $monthNumber, 1)->format('M')
                );

                $query->where(function (Builder $where) use (
                    $monthNumber,
                    $monthAbbr,
                    $yearToken
                ) {
                    $where->where(function (Builder $monthWhere) use (
                        $monthNumber,
                        $monthAbbr
                    ) {
                        $monthWhere
                            ->whereRaw(
                                'CAST(po.order_month AS UNSIGNED) = ?',
                                [$monthNumber]
                            )
                            ->orWhereRaw(
                                'LOWER(LEFT(po.order_month, 3)) = ?',
                                [$monthAbbr]
                            );
                    });

                    if (
                        $yearToken !== ''
                        && preg_match('/^\d{4}$/', $yearToken)
                    ) {
                        $where->where('po.order_year', (int) $yearToken);
                    }
                });
            } else {
                $query->whereRaw(
                    "CONCAT(UPPER(LEFT(po.order_month, 3)), ' ', po.order_year) LIKE ?",
                    [$like]
                );
            }
        }

        return $query;
    }

    protected function formatMonthOrder($month, $year): string
    {
        if ($month === null || $month === '') {
            return '-';
        }

        try {
            if (is_numeric($month)) {
                $monthNumber = (int) $month;

                if ($monthNumber < 1 || $monthNumber > 12) {
                    return strtoupper((string) $month)
                        . ($year ? ' ' . $year : '');
                }

                $label = Carbon::create(2000, $monthNumber, 1)->format('M');
            } else {
                $label = Carbon::parse((string) $month . ' 2000')->format('M');
            }

            return strtoupper($label) . ($year ? ' ' . $year : '');
        } catch (\Throwable $e) {
            return strtoupper(substr((string) $month, 0, 3))
                . ($year ? ' ' . $year : '');
        }
    }

    protected function buildRows(): void
    {
        $records = $this->query()
            ->orderBy('po.po_number')
            ->orderBy('po.order_year')
            ->orderBy('po.order_month')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->get();

        foreach ($records as $record) {
            $ready = (int) $record->ready_qty;
            $release = (int) $record->release_qty;
            $repair = (int) $record->repair_qty;
            $total = $ready + $release + $repair;

            $this->rows[] = [
                $record->po_number,
                $this->formatMonthOrder(
                    $record->order_month,
                    $record->order_year
                ),
                $record->article_no ?? '-',
                $record->article_name ?? '-',
                $record->colour_name ?? '-',
                $total,
                $ready,
                $release,
                $repair,
            ];

            $this->totals['stock_total'] += $total;
            $this->totals['ready_qty'] += $ready;
            $this->totals['release_qty'] += $release;
            $this->totals['repair_qty'] += $repair;
        }
    }

    public function array(): array
    {
        $rows = $this->rows;

        $rows[] = [
            'GRAND TOTAL',
            '',
            '',
            '',
            '',
            $this->totals['stock_total'],
            $this->totals['ready_qty'],
            $this->totals['release_qty'],
            $this->totals['repair_qty'],
        ];

        return $rows;
    }

    public function headings(): array
    {
        return [
            'PO NUMBER',
            'MONTH ORDER',
            'ARTICLE NO',
            'ITEM',
            'COLOUR',
            'STOCK TOTAL',
            'READY',
            'RELEASE',
            'REPAIR',
        ];
    }

    public function title(): string
    {
        return 'Stock Overview';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:I{$lastRow}");

                $sheet->getStyle("A1:I{$lastRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                $sheet->getStyle('A1:I1')->applyFromArray([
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
                    ],
                ]);

                $sheet->getStyle("A{$lastRow}:I{$lastRow}")
                    ->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'E2F0D9'],
                        ],
                    ]);

                foreach ([
                    'F' => 'STOCK TOTAL',
                    'G' => 'READY',
                    'H' => 'RELEASE',
                    'I' => 'REPAIR',
                ] as $column => $label) {
                    $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                $sheet->getColumnDimension('A')->setWidth(22);
                $sheet->getColumnDimension('B')->setWidth(16);
                $sheet->getColumnDimension('C')->setWidth(18);
                $sheet->getColumnDimension('D')->setWidth(28);
                $sheet->getColumnDimension('E')->setWidth(20);

                foreach (['F', 'G', 'H', 'I'] as $column) {
                    $sheet->getColumnDimension($column)->setWidth(15);
                }
            },
        ];
    }
}
