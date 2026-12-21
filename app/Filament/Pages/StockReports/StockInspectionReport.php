<?php

namespace App\Filament\Pages\StockReports;

class StockInspectionReport extends BaseStockReport
{
    protected static string $reportKey = 'inspection';
    protected static ?string $slug = 'stock-reports/inspection';
    protected static ?string $title = 'Stock Inspection Report';
    protected static string $reportTitle = 'Stock Inspection Report';
    protected static string $reportDescription = 'Hasil inspeksi pada rentang tanggal yang dipilih.';
}
