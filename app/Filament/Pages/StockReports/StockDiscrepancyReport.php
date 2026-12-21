<?php

namespace App\Filament\Pages\StockReports;

class StockDiscrepancyReport extends BaseStockReport
{
    protected static string $reportKey = 'discrepancy';
    protected static ?string $slug = 'stock-reports/discrepancy';
    protected static ?string $title = 'Stock Discrepancy Report';
    protected static string $reportTitle = 'Stock Discrepancy Report';
    protected static string $reportDescription = 'Membandingkan saldo ledger saat ini dengan snapshot terbaru; bukan histori transaksi.';
}
