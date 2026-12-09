<?php

use App\Http\Controllers\Api\V1\InlineSyncController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\TvBoardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::get('/locale/{locale}', [PwaController::class, 'switchLocale'])->name('locale.switch');

Route::middleware(['auth', 'factory.scope'])->group(function (): void {
    Route::get('/pwa/inline', [PwaController::class, 'inline'])->name('pwa.inline');
    Route::get('/tv/board', [TvBoardController::class, 'index'])->name('tv.board');
    Route::get('/photos/{photo}', [InlineSyncController::class, 'showPhoto'])->name('photos.show');

    Route::prefix('exports')->name('exports.')->group(function (): void {
        Route::get('/summary/pdf', [ExportController::class, 'dailySummaryPdf'])->name('summary.pdf');
        Route::get('/summary/excel', [ExportController::class, 'dailySummaryExcel'])->name('summary.excel');
        Route::get('/buyer-audit/{buyerId}/pdf', [ExportController::class, 'buyerAuditPdf'])->name('buyer-audit.pdf');
        Route::get('/operators/{operator}/qr', [ExportController::class, 'operatorQrCard'])->name('operator-qr');
    });
});
