<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('brand_code')
                    ->label('Brand Code')
                    ->placeholder('Contoh: BR001')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                TextInput::make('brand_name')
                    ->label('Brand Name')
                    ->placeholder('Contoh: Brand A')
                    ->required()
                    ->maxLength(100),

                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->inline(false),
            ])
            ->columns(2);
    }
}
