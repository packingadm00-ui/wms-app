<?php

namespace App\Filament\Pages\StockReports;

class StockShortageReport extends BaseStockReport
{
    protected static string $reportKey = 'shortage';
    protected static ?string $slug = 'stock-reports/shortage';
    protected static ?string $title = 'Stock Shortage Report';
    protected static string $reportTitle = 'Stock Shortage Report';
    protected static string $reportDescription = 'Menampilkan quantity PO yang belum terpenuhi oleh Release Inspection.';
}
