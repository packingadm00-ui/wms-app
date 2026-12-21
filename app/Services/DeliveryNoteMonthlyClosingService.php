<?php

namespace App\Services;

use App\Models\DeliveryNote;
use App\Models\DeliveryNoteMonthlyClosing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryNoteMonthlyClosingService
{
    public function closePeriod(int $year, int $month, ?string $notes = null): DeliveryNoteMonthlyClosing
    {
        if ($year < 2000 || $month < 1 || $month > 12) {
            throw ValidationException::withMessages([
                'period' => 'Periode tahun atau bulan tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($year, $month, $notes) {

            /*
             * Pastikan baris periode tersedia.
             * Unique index tahun + bulan mencegah duplikasi.
             */
            DB::table('delivery_note_monthly_closings')->insertOrIgnore([
                'period_year' => $year,
                'period_month' => $month,
                'status' => 'Open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            /*
             * Kunci baris periode agar proses Closing
             * tidak berjalan bersamaan dengan proses lain
             * yang menggunakan mekanisme lock periode.
             */
            $period = DeliveryNoteMonthlyClosing::query()
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->lockForUpdate()
                ->firstOrFail();

            if ($period->status === 'Closed') {
                throw ValidationException::withMessages([
                    'period' => 'Periode ini sudah di-Closing.',
                ]);
            }

            /*
             * Surat Jalan Draft menghalangi Closing.
             * Periode tanpa Surat Jalan tetap boleh ditutup.
             */
            $hasDraft = DeliveryNote::query()
                ->whereYear('note_date', $year)
                ->whereMonth('note_date', $month)
                ->where('status', 'Draft')
                ->exists();

            if ($hasDraft) {
                throw ValidationException::withMessages([
                    'period' => 'Closing ditolak. Masih ada Surat Jalan berstatus Draft pada periode ini.',
                ]);
            }

            $period->update([
                'status' => 'Closed',
                'closed_by' => auth()->id(),
                'closed_at' => now(),
                'notes' => $notes,
            ]);

            return $period->fresh(['closedBy']);
        }, 3);
    }
}
