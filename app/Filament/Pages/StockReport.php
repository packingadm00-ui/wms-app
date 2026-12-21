<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class StockReport extends Page
{
    protected string $view = 'filament.pages.stock-report';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'Stock Report';
    protected static ?string $title = 'Stock Report Center';
    protected static string|\UnitEnum|null $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 4;
}
