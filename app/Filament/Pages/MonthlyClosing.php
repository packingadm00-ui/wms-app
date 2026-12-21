<?php

namespace App\Filament\Pages;

use App\Models\DeliveryNoteMonthlyClosing;
use App\Services\DeliveryNoteMonthlyClosingService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Livewire\WithPagination;

class MonthlyClosing extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.monthly-closing';

    protected static ?string $navigationLabel = 'Monthly Closing';
    protected static ?string $title = 'Monthly Closing';
    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?int $navigationSort = 3;
    protected static ?string $slug = 'monthly-closing';

    public int $periodYear;
    public int $periodMonth;

    public string $notes = '';

    public function mount(): void
    {
        $this->periodYear = (int) now()->year;
        $this->periodMonth = (int) now()->month;
    }

    public function getRowsProperty()
    {
        return DeliveryNoteMonthlyClosing::query()
            ->with('closedBy')
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->paginate(15);
    }

    public function closePeriod(): void
    {
        $this->validate([
            'periodYear' => ['required', 'integer', 'min:2000', 'max:9999'],
            'periodMonth' => ['required', 'integer', 'between:1,12'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            app(DeliveryNoteMonthlyClosingService::class)->closePeriod(
                $this->periodYear,
                $this->periodMonth,
                $this->notes ?: null
            );

            $this->notes = '';
            $this->resetPage();

            Notification::make()
                ->title('Monthly Closing berhasil')
                ->body(sprintf(
                    'Periode %02d/%d berhasil ditutup.',
                    $this->periodMonth,
                    $this->periodYear
                ))
                ->success()
                ->send();

        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            Notification::make()
                ->title('Monthly Closing gagal')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();
        }
    }
}
