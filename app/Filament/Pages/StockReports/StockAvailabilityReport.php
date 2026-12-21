<?php

namespace App\Filament\Pages\StockReports;

class StockAvailabilityReport extends BaseStockReport
{
    protected static string $reportKey = 'availability';
    protected static ?string $slug = 'stock-reports/availability';
    protected static ?string $title = 'Stock Availability Report';
    protected static string $reportTitle = 'Stock Availability Report';
    protected static string $reportDescription = 'Menampilkan saldo Ready, Release, dan Repair per PO dan ukuran.';
}
