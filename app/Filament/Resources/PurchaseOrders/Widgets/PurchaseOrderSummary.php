<?php

namespace App\Filament\Resources\PurchaseOrders\Widgets;

use Filament\Widgets\Widget;

class PurchaseOrderSummary extends Widget
{
    protected string $view = 'filament.resources.purchase_orders.po-summary';

    public ?\App\Models\PurchaseOrder $record = null;

    protected int|string|array $columnSpan = 'full';
}
