<?php

namespace App\Exports\Stock;

use App\Exports\Stock\Sheets\StockOverviewSheet;
use App\Exports\Stock\Sheets\StockTotalSheet;
use App\Exports\Stock\Sheets\ReadyInspectionSheet;
use App\Exports\Stock\Sheets\ReleaseInspectionSheet;
use App\Exports\Stock\Sheets\RepairStockSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StockWorkbookExport implements Export, WithMultipleSheets
{
    protected string $search;
    protected string $monthOrderFilter;

    public function __construct(
        string $search = '',
        string $monthOrderFilter = ''
    ) {
        $this->search = $search;
        $this->monthOrderFilter = $monthOrderFilter;
    }

    public function sheets(): array
    {
        return [
            new StockOverviewSheet(
                $this->search,
                $this->monthOrderFilter
            ),
            new StockTotalSheet(),
            new ReadyInspectionSheet(),
            new ReleaseInspectionSheet(),
            new RepairStockSheet(),
        ];
    }
}
