<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('po_number')
                    ->label('Customer PO Number')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),

                Select::make('customer_id')
                    ->label('Customer')
                    ->options(
                        fn () => Customer::where('is_active', true)
                            ->orderBy('customer_name')
                            ->pluck('customer_name', 'id')
                    )
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required()
                    ->afterStateUpdated(function (callable $set) {
                        $set('customer_address_id', null);
                    }),

                Select::make('customer_address_id')
                    ->label('Shipping Address')
                    ->options(function (callable $get) {
                        $customerId = $get('customer_id');

                        if (! $customerId) {
                            return [];
                        }

                        return CustomerAddress::where(
                            'customer_id',
                            $customerId
                        )
                            ->where('is_active', true)
                            ->orderByDesc('is_default')
                            ->get()
                            ->mapWithKeys(fn ($address) => [
                                $address->id => $address->address_name
                                    . ' - '
                                    . $address->city,
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->required(),

                Select::make('order_month')
                    ->label('Order Month')
                    ->options([
                        'January' => 'January',
                        'February' => 'February',
                        'March' => 'March',
                        'April' => 'April',
                        'May' => 'May',
                        'June' => 'June',
                        'July' => 'July',
                        'August' => 'August',
                        'September' => 'September',
                        'October' => 'October',
                        'November' => 'November',
                        'December' => 'December',
                    ])
                    ->required(),

                TextInput::make('order_year')
                    ->label('Order Year')
                    ->numeric()
                    ->integer()
                    ->minValue(2000)
                    ->maxValue(2100)
                    ->required(),

                DatePicker::make('po_date')
                    ->label('PO Date')
                    ->native(false),
                    

                DatePicker::make('etd')
                    ->label('ETD')
                    ->native(false)
                    ->afterOrEqual('po_date'),

                Select::make('po_category')
                    ->label('PO Category')
                    ->options([
                        'PROMO' => 'PROMO',
                        'PRE-PACK' => 'PRE-PACK',
                        'UMA' => 'UMA',
                        'DM-MP' => 'DM-MP',
                        'BUFFER' => 'BUFFER',
                    ])
                    ->required()
                    ->native(false),    

                Select::make('status')
                    ->label('PO Status')
                    ->options([
                        'Draft' => 'Draft',
                        'Confirmed' => 'Confirmed',
                        'Closed' => 'Closed',
                        'Cancelled' => 'Cancelled',
                    ])
                    ->default('Draft')
                    ->required(),

                Textarea::make('notes')
                    ->label('Notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }
}
