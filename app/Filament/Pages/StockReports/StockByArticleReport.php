<?php

namespace App\Filament\Pages\StockReports;

class StockByArticleReport extends BaseStockReport
{
    protected static string $reportKey = 'by_article';
    protected static ?string $slug = 'stock-reports/by-article';
    protected static ?string $title = 'Stock by Article Report';
    protected static string $reportTitle = 'Stock by Article Report';
    protected static string $reportDescription = 'Rekap quantity PO dan saldo stok per Article dan Colour.';
}
