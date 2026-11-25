<?php

namespace App\Filament\Pages;

use App\Imports\ArticleNameImport;
use App\Models\ArticleName;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class ImportArticleNames extends Page
{
    use WithFileUploads;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Import Article Names';

    protected static ?string $title = 'Import Article Names';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected string $view = 'filament.pages.import-article-names';

    public $file = null;

    public string $duplicateHandling = 'skip';

    public array $previewRows = [];

    public array $previewErrors = [];

    public array $importResults = [];

    public bool $hasPreview = false;

    public bool $hasImported = false;

    public function previewImport(): void
    {
        $this->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240',
            ],
        ]);

        $this->reset([
            'previewRows',
            'previewErrors',
            'importResults',
            'hasPreview',
            'hasImported',
        ]);

        try {
            $import = new ArticleNameImport();

            Excel::import($import, $this->file->getRealPath());

            $this->previewRows = $import->rows;
            $this->previewErrors = $import->errors;
            $this->hasPreview = true;

            Notification::make()
                ->title('Excel berhasil dibaca')
                ->body('Silakan periksa hasil preview sebelum import.')
                ->success()
                ->send();

        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Gagal membaca file Excel')
                ->body('Periksa format file dan heading kolom Excel.')
                ->danger()
                ->send();
        }
    }

    public function confirmImport(): void
    {
        $this->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240',
            ],
            'duplicateHandling' => [
                'required',
                'in:skip,update',
            ],
        ]);

        if (! $this->hasPreview) {
            Notification::make()
                ->title('Preview belum tersedia')
                ->body('Silakan preview file Excel terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        try {
            // Baca ulang file agar data yang diproses
            // berasal dari file upload, bukan preview di browser.
            $import = new ArticleNameImport();

            Excel::import($import, $this->file->getRealPath());

            $inserted = 0;
            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use (
                $import,
                &$inserted,
                &$updated,
                &$skipped
            ) {
                foreach ($import->rows as $row) {

                    $existing = ArticleName::query()
                        ->where('article_name', $row['article_name'])
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {

                        if ($this->duplicateHandling === 'skip') {
                            $skipped++;
                            continue;
                        }

                        $existing->first_registration_month =
                            $row['first_registration_month'];

                        $existing->first_registration_year =
                            $row['first_registration_year'];

                        $existing->description =
                            $row['description'];

                        $existing->is_active =
                            $row['is_active'];

                        $existing->save();

                        $updated++;

                    } else {

                        $articleName = new ArticleName();

                        $articleName->article_name =
                            $row['article_name'];

                        $articleName->first_registration_month =
                            $row['first_registration_month'];

                        $articleName->first_registration_year =
                            $row['first_registration_year'];

                        $articleName->description =
                            $row['description'];

                        $articleName->is_active =
                            $row['is_active'];

                        $articleName->save();

                        $inserted++;
                    }
                }
            });

            $this->importResults = [
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
                'failed' => count($import->errors),
            ];

            $this->hasImported = true;

            // Perbarui preview sesuai kondisi database terbaru.
            $this->previewRows = $import->rows;
            $this->previewErrors = $import->errors;

            Notification::make()
                ->title('Import berhasil diproses')
                ->body("Inserted: {$inserted} | Updated: {$updated} | Skipped: {$skipped}")
                ->success()
                ->send();

        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Import gagal')
                ->body('Terjadi kesalahan. Tidak ada perubahan parsial yang disimpan.')
                ->danger()
                ->send();
        }
    }

    public function resetImport(): void
    {
        $this->reset([
            'file',
            'duplicateHandling',
            'previewRows',
            'previewErrors',
            'importResults',
            'hasPreview',
            'hasImported',
        ]);

        $this->duplicateHandling = 'skip';
    }
}
