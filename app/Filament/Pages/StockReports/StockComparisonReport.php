<?php

namespace App\Filament\Pages\StockReports;

class StockComparisonReport extends BaseStockReport
{
    protected static string $reportKey = 'comparison';
    protected static ?string $slug = 'stock-reports/comparison';
    protected static ?string $title = 'Stock Comparison Report';
    protected static string $reportTitle = 'Stock Comparison Report';
    protected static string $reportDescription = 'Membandingkan dua snapshot stok terbaru yang tersedia.';
}
