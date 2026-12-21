<?php

namespace App\Filament\Pages\StockReports;

class StockByLocationReport extends BaseStockReport
{
    protected static string $reportKey = 'location';
    protected static ?string $slug = 'stock-reports/location';
    protected static ?string $title = 'Stock by Location Report';
    protected static string $reportTitle = 'Stock by Location Report';
    protected static string $reportDescription = 'Belum dapat dihitung akurat karena lokasi belum dicatat pada stock ledger dan snapshot.';
}
