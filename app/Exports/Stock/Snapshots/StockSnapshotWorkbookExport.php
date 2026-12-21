<?php

namespace App\Exports\Stock\Snapshots;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StockSnapshotWorkbookExport implements Export, WithMultipleSheets
{
    protected int $snapshotId;

    public function __construct(int $snapshotId)
    {
        $this->snapshotId = $snapshotId;
    }

    public function sheets(): array
    {
        return [
            new SnapshotStockOverviewSheet($this->snapshotId),
            new SnapshotStockTotalSheet($this->snapshotId),
            new SnapshotReadyInspectionSheet($this->snapshotId),
            new SnapshotReleaseInspectionSheet($this->snapshotId),
            new SnapshotRepairStockSheet($this->snapshotId),
        ];
    }
}
