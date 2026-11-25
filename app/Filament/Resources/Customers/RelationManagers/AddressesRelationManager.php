<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Shipping Address Information')
                    ->schema([
                        TextInput::make('address_name')
                            ->label('Address Name')
                            ->placeholder('Contoh: Gudang Jakarta')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('recipient_name')
                            ->label('Recipient Name')
                            ->placeholder('Nama penerima')
                            ->maxLength(150),

                        TextInput::make('phone')
                            ->label('Phone')
                            ->tel()
                            ->maxLength(30),

                        Textarea::make('address')
                            ->label('Full Address')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('city')
                            ->label('City')
                            ->maxLength(100),

                        TextInput::make('province')
                            ->label('Province')
                            ->maxLength(100),

                        TextInput::make('postal_code')
                            ->label('Postal Code')
                            ->maxLength(10),
                    ])
                    ->columns(2),

                Section::make('Address Settings')
                    ->schema([
                        Toggle::make('is_default')
                            ->label('Default Address')
                            ->default(false),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('address_name')
            ->columns([
                TextColumn::make('address_name')
                    ->label('Address Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('recipient_name')
                    ->label('Recipient')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('city')
                    ->label('City')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('province')
                    ->label('Province')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('is_default')
                    ->label('Default')
                    ->badge()
                    ->formatStateUsing(
                        fn (bool $state): string => $state
                            ? 'Default'
                            : 'Regular'
                    )
                    ->color(
                        fn (bool $state): string => $state
                            ? 'success'
                            : 'gray'
                    ),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (bool $state): string => $state
                            ? 'Active'
                            : 'Inactive'
                    )
                    ->color(
                        fn (bool $state): string => $state
                            ? 'success'
                            : 'gray'
                    ),
            ])
            ->filters([
                TernaryFilter::make('is_default')
                    ->label('Default Address')
                    ->trueLabel('Default')
                    ->falseLabel('Regular'),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
