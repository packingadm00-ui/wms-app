<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use App\Models\ProductionReceipt;
use Filament\Pages\Page;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\Action;
use App\Filament\Pages\ProductionScanning;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Filament\Notifications\Notification;

class ReceivingHistory extends Page implements HasTable 
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.receiving-history';

    protected static ?string $navigationLabel = 'Receiving History';

    protected static ?string $title = 'Production Receiving History';

    protected static string|\UnitEnum|null $navigationGroup = 'Production';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'receiving-history';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProductionReceipt::query()
                    ->with(['location', 'receivedBy'])
                    ->withCount('scanLogs')
                    ->withSum('scanLogs', 'quantity')
                    ->orderByDesc('production_date')
                    ->orderByDesc('hour_period')
                    ->orderByDesc('id')
            )
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('Receipt No')
                    ->searchable()
                    ->copyable(),

                 TextColumn::make('production_date')
                    ->label('Production Date')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('line_name')
                    ->label('Line')
                    ->searchable(),

                TextColumn::make('hour_period')
                    ->label('Hour')
                    ->formatStateUsing(fn ($state) => substr($state, 0, 5))
                    ->sortable(),

                TextColumn::make('lori_number')
                    ->label('Lori')
                    ->searchable(),

                TextColumn::make('scan_logs_sum_quantity')
                    ->label('Total Pairs')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Draft' => 'warning',
                        'Posted' => 'success',
                        default => 'gray',
                    }),
            ])
             ->filters([
                SelectFilter::make('status')
                    ->options([
                        'Draft' => 'Draft',
                        'Posted' => 'Posted',
                    ]),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open / Edit')
                    ->icon('heroicon-o-folder-open')
                    ->color('primary')
                    ->url(fn (ProductionReceipt $record): string => ProductionScanning::getUrl([
                        'receipt' => $record->id,
                    ])),
                 Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (ProductionReceipt $record): string => route('production-receiving.print', [
                        'receipt' => $record->id,
                    ]))
                    ->openUrlInNewTab(),

    
                
                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn (ProductionReceipt $record): string =>
                        $record->status === 'Closed'
                            ? 'Receipt Closed hanya dapat dihapus oleh Admin. Masukkan password akun Anda untuk konfirmasi.'
                            : 'Hapus Receipt ini beserta seluruh detail dan riwayat scanning?'
                    )
                    ->form(fn (ProductionReceipt $record): array =>
                        $record->status === 'Closed'
                            ? [
                                TextInput::make('password')
                                    ->label('Admin Password')
                                    ->password()
                                    ->required()
                                    ->revealable(),
                            ]
                            : []
                    )
                    ->visible(fn (ProductionReceipt $record): bool =>
                        in_array($record->status, ['Draft', 'Posted'], true)
                        || ($record->status === 'Closed' && Filament::auth()->user()?->isAdmin())
                    )
                    ->action(function (ProductionReceipt $record, array $data): void {
                        if ($record->status === 'Closed') {
                            $user = auth()->user();

                            if (!$user || !$user->isAdmin()) {
                                Notification::make()
                                    ->danger()
                                    ->title('Access Denied')
                                    ->body('Hanya Admin yang dapat menghapus Receipt Closed.')
                                    ->send();

                                return;
                            }

                            if (!Hash::check($data['password'] ?? '', $user->getAuthPassword())) {
                                Notification::make()
                                    ->danger()
                                    ->title('Password Salah')
                                    ->body('Password Admin tidak sesuai.')
                                    ->send();

                                return;
                            }
                        } elseif (!in_array($record->status, ['Draft', 'Posted'], true)) {
                            Notification::make()
                                ->danger()
                                ->title('Delete Ditolak')
                                ->body('Receipt dengan status ini tidak dapat dihapus.')
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()
                            ->success()
                            ->title('Receipt Deleted')
                            ->body('Receipt berhasil dihapus.')
                            ->send();
                    })
                ])
            ->defaultSort('production_date', 'desc')
            ->paginated([10, 25, 50]);        
    }

}