<?php

namespace App\Filament\Pages;

use App\Models\Customer;
use App\Models\ArticleName;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PurchaseOrderReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Purchase Order Report';

    protected static ?string $title = 'Purchase Order Report';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.purchase-order-report';

    protected function getViewData(): array
    {
        return [
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('customer_name')
                ->get(['id', 'customer_name']),

            'articleNames' => ArticleName::query()
                ->where('is_active', true)
                ->orderBy('article_name')
                ->get(['id', 'article_name']),

            'years' => range(
                (int) date('Y') - 5,
                (int) date('Y') + 2
            ),
        ];
    }
}
