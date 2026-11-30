<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\MasterDataController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('complaints.index'))->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', fn() => redirect()->route('complaints.index'))->name('dashboard');

    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create');
        Route::post('/', [ComplaintController::class, 'store'])->name('store');
        Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');

        Route::put('/{complaint}/investigate', [ComplaintController::class, 'investigate'])->name('investigate');
        Route::put('/{complaint}/finance', [ComplaintController::class, 'financeCheck'])->name('finance');
        Route::post('/{complaint}/approve/{approval}', [ComplaintController::class, 'approve'])->name('approve');
        Route::put('/{complaint}/close', [ComplaintController::class, 'closeCase'])->name('close');

        Route::get('/{complaint}/pdf/complain', [ComplaintController::class, 'printComplainPdf'])->name('pdf.complain');
        Route::get('/{complaint}/pdf/closing', [ComplaintController::class, 'printClosingPdf'])->name('pdf.closing');
    });

    Route::post('/master/categories', [MasterDataController::class, 'storeCategory'])->name('master.categories.store');
    Route::post('/master/problems', [MasterDataController::class, 'storeProblem'])->name('master.problems.store');
});

require __DIR__ . '/settings.php';
