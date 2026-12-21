<?php

namespace App\Filament\Pages\StockReports;

class StockByPoReport extends BaseStockReport
{
    protected static string $reportKey = 'by_po';
    protected static ?string $slug = 'stock-reports/by-po';
    protected static ?string $title = 'Stock by PO Report';
    protected static string $reportTitle = 'Stock by PO Report';
    protected static string $reportDescription = 'Rekap quantity PO dan saldo stok per Purchase Order.';
}
