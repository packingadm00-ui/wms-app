<?php

namespace App\Filament\Pages\StockReports;

class StockAgingReport extends BaseStockReport
{
    protected static string $reportKey = 'aging';
    protected static ?string $slug = 'stock-reports/aging';
    protected static ?string $title = 'Stock Aging Report';
    protected static string $reportTitle = 'Stock Aging Report';
    protected static string $reportDescription = 'Umur stok diproksikan dari tanggal PO (po_date), bukan tanggal penerimaan fisik.';
}
