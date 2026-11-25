<?php

namespace App\Filament\Pages;

use App\Imports\ArticleImport;
use App\Models\Article;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class ImportArticles extends Page
{
    use WithFileUploads;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Import Articles';

    protected static ?string $title = 'Import Articles';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected string $view = 'filament.pages.import-articles';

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
            $import = new ArticleImport();

            Excel::import($import, $this->file->getRealPath());

            $this->previewRows = $import->rows;
            $this->previewErrors = $import->errors;
            $this->hasPreview = true;

            Notification::make()
                ->title('Excel berhasil dibaca')
                ->body('Periksa data Articles sebelum melakukan import.')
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
            // Baca ulang file untuk memastikan data yang diimport
            // berasal dari file yang sedang diunggah.
            $import = new ArticleImport();

            Excel::import($import, $this->file->getRealPath());

            $results = DB::transaction(function () use ($import) {
                $inserted = 0;
                $updated = 0;
                $skipped = 0;

                foreach ($import->rows as $row) {
                    $article = Article::query()
                        ->where('article_no', $row['article_no'])
                        ->lockForUpdate()
                        ->first();

                    if ($article) {
                        if ($this->duplicateHandling === 'skip') {
                            $skipped++;
                            continue;
                        }

                        $hasItems = $article->items()->exists();

                        $updateData = [
                            'article_name_id' => $row['article_name_id'],
                            'brand_id' => $row['brand_id'],
                            'gender' => $row['gender'],
                            'fob' => $row['fob'],
                            'hpp' => $row['hpp'],
                            'ppn_percentage' => $row['ppn_percentage'],
                            'inc_ppn' => $row['inc_ppn'],
                            'first_registration_month' => $row['first_registration_month'],
                            'first_registration_year' => $row['first_registration_year'],
                            'is_active' => $row['is_active'],
                        ];

                        // Lindungi relasi Item yang sudah terbentuk.
                        if ($hasItems) {
                            unset(
                                $updateData['article_name_id'],
                                $updateData['gender']
                            );
                        }

                        // Article No tidak pernah diubah.
                        $article->update($updateData);

                        $updated++;

                    } else {
                        Article::create([
                            'article_no' => $row['article_no'],
                            'article_name_id' => $row['article_name_id'],
                            'brand_id' => $row['brand_id'],
                            'gender' => $row['gender'],
                            'fob' => $row['fob'],
                            'hpp' => $row['hpp'],
                            'ppn_percentage' => $row['ppn_percentage'],
                            'inc_ppn' => $row['inc_ppn'],
                            'first_registration_month' => $row['first_registration_month'],
                            'first_registration_year' => $row['first_registration_year'],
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
                ->title('Import Articles selesai')
                ->body('Data berhasil diproses. Periksa hasil import di halaman ini.')
                ->success()
                ->send();

        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Import Articles gagal')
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
