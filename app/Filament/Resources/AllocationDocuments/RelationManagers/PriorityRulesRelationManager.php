<?php

namespace App\Filament\Resources\AllocationDocuments\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriorityRulesRelationManager extends RelationManager
{
    protected static string $relationship = 'rules';

    protected static ?string $title = 'Priority Rules';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Allocation Priority Rule')
                    ->schema([
                        TextInput::make('priority_order')
                            ->label('Priority Order')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),

                        Select::make('po_category')
                            ->label('PO Category')
                            ->options([
                                'PROMO' => 'PROMO',
                                'PRE-PACK' => 'PRE-PACK',
                                'UMA' => 'UMA',
                                'DM-MP' => 'DM-MP',
                                'BUFFER' => 'BUFFER',
                            ])
                            ->required(),

                        Select::make('target_percentage')
                            ->label('Target Percentage')
                            ->options([
                                50 => '50%',
                                75 => '75%',
                                100 => '100%',
                            ])
                            ->required(),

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
            ->recordTitleAttribute('po_category')
            ->columns([
                TextColumn::make('priority_order')
                    ->label('Priority')
                    ->sortable(),

                TextColumn::make('po_category')
                    ->label('PO Category')
                    ->badge()
                    ->color('info'),

                TextColumn::make('target_percentage')
                    ->label('Target')
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->sortable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (bool $state) => $state ? 'Active' : 'Inactive'
                    )
                    ->color(
                        fn (bool $state) => $state ? 'success' : 'gray'
                    ),
            ])
            ->defaultSort('priority_order', 'asc')
            ->headerActions([
                CreateAction::make()
                    ->visible(fn () => $this->getOwnerRecord()->status === 'Draft'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn () => $this->getOwnerRecord()->status === 'Draft'),

                DeleteAction::make()
                    ->visible(fn () => $this->getOwnerRecord()->status === 'Draft'),
            ]);
    }
}
