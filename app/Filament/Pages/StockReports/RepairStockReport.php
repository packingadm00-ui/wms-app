<?php

namespace App\Filament\Pages\StockReports;

class RepairStockReport extends BaseStockReport
{
    protected static string $reportKey = 'repair';
    protected static ?string $slug = 'stock-reports/repair';
    protected static ?string $title = 'Repair Stock Report';
    protected static string $reportTitle = 'Repair Stock Report';
    protected static string $reportDescription = 'Saldo Repair Stock berdasarkan bucket ledger repair.';
}
