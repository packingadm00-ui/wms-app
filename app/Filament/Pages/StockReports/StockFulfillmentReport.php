<?php

namespace App\Filament\Pages\StockReports;

class StockFulfillmentReport extends BaseStockReport
{
    protected static string $reportKey = 'fulfillment';
    protected static ?string $slug = 'stock-reports/fulfillment';
    protected static ?string $title = 'Stock Fulfillment Report';
    protected static string $reportTitle = 'Stock Fulfillment Report';
    protected static string $reportDescription = 'Persentase pemenuhan dihitung dari Release Inspection dibanding quantity PO.';
}
