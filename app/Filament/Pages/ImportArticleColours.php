<?php

namespace App\Filament\Pages;

use App\Imports\ArticleColourImport;
use App\Models\ArticleColour;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class ImportArticleColours extends Page
{
    use WithFileUploads;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Import Article Colours';

    protected static ?string $title = 'Import Article Colours';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected string $view = 'filament.pages.import-article-colours';

    public $file = null;

    public array $previewRows = [];

    public array $previewErrors = [];

    public bool $hasPreview = false;

    public string $duplicateHandling = 'skip';

    public array $importResults = [];

    public bool $importCompleted = false;

    public function previewImport(): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $this->reset([
            'previewRows',
            'previewErrors',
            'hasPreview',
            'importResults',
            'importCompleted',
        ]);

        try {
            $import = new ArticleColourImport();

            Excel::import($import, $this->file->getRealPath());

            $this->previewRows = $import->rows;
            $this->previewErrors = $import->errors;
            $this->hasPreview = true;

            Notification::make()
                ->title('Excel berhasil dibaca')
                ->body('Periksa data Article Colours sebelum melakukan import.')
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
        if (! $this->hasPreview || ! $this->file) {
            Notification::make()
                ->title('Preview belum tersedia')
                ->body('Upload dan preview file Excel terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $this->validate([
            'duplicateHandling' => ['required', 'in:skip,update'],
        ]);

        try {
            // Baca ulang file agar data yang diproses berasal
            // dari file yang sedang diunggah.
            $import = new ArticleColourImport();

            Excel::import($import, $this->file->getRealPath());

            $results = DB::transaction(function () use ($import) {
                $inserted = 0;
                $updated = 0;
                $skipped = 0;

                foreach ($import->rows as $row) {
                    $colour = ArticleColour::query()
                        ->where('article_name_id', $row['article_name_id'])
                        ->where('colour_code', $row['colour_code'])
                        ->lockForUpdate()
                        ->first();

                    if ($colour) {
                        if ($this->duplicateHandling === 'skip') {
                            $skipped++;
                            continue;
                        }

                        // Jangan ubah Article Name dan Colour Code.
                        // Keduanya merupakan identitas warna.
                        $colour->update([
                            'colour_name' => $row['colour_name'],
                            'is_active' => $row['is_active'],
                        ]);

                        $updated++;

                    } else {
                        ArticleColour::create([
                            'article_name_id' => $row['article_name_id'],
                            'colour_name' => $row['colour_name'],
                            'colour_code' => $row['colour_code'],
                            'is_active' => $row['is_active'],
                        ]);

                        $inserted++;
                    }
                }

                return [
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'failed' => count($import->errors),
                ];
            });

            $this->importResults = $results;
            $this->importCompleted = true;

            Notification::make()
                ->title('Import Article Colours selesai')
                ->body('Data berhasil diproses.')
                ->success()
                ->send();

        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Import Article Colours gagal')
                ->body('Terjadi kesalahan saat menyimpan data. Periksa log aplikasi untuk detailnya.')
                ->danger()
                ->send();
        }
    }

    public function resetImport(): void
    {
        $this->reset([
            'file',
            'previewRows',
            'previewErrors',
            'hasPreview',
            'duplicateHandling',
            'importResults',
            'importCompleted',
        ]);

        $this->duplicateHandling = 'skip';
    }
}
