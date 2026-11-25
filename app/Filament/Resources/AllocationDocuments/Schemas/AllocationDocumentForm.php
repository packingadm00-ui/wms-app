<?php

namespace App\Filament\Resources\AllocationDocuments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AllocationDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Allocation Information')
                    ->description('General information for this allocation document.')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('allocation_date')
                            ->label('Allocation Date')
                            ->default(now())
                            ->required()
                            ->native(false),

                        Textarea::make('notes')
                            ->label('Notes')
                            ->rows(2)
                            ->columnSpanFull()
                            ->nullable(),
                    ]),
            ]);
    }
}
