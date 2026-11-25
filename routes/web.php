<?php


use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PurchaseOrder\PurchaseOrderReportExport;




Route::middleware(['auth'])->get('/test-po-export', function () {
    $filters = [
        'start_month' => request('start_month', 'January'),
        'start_year' => (int) request('start_year', date('Y')),
        'period_months' => (int) request('period_months', 1),
        'customer_id' => request('customer_id'),
        'article_name_id' => request('article_name_id'),
    ];

    $filename = 'PO_Report_'
        . $filters['start_month']
        . '_'
        . $filters['start_year']
        . '.xlsx';

    return Excel::download(
        new PurchaseOrderReportExport($filters),
        $filename
    );
});

Route::middleware(['auth'])->group(function () {
    Route::livewire(
        '/production-receiving/{receipt}/print',
        'print-production-receiving'
    )->name('production-receiving.print');
});

Route::livewire(
    '/production-report/print',
    'print-production-report'
)->name('production-report.print');