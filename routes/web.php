<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\UserManagementController;
use App\Livewire\Dashboard;
use App\Livewire\DashboardTv;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/dashboard/tv', DashboardTv::class)->name('dashboard.tv');

    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create');
        Route::post('/', [ComplaintController::class, 'store'])->name('store');
        Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');

        // Route Edit & Delete Complain (otomatis menjadi complaints.edit, complaints.update, complaints.destroy)
        Route::get('/{complaint}/edit', [ComplaintController::class, 'edit'])->name('edit');
        Route::put('/{complaint}', [ComplaintController::class, 'update'])->name('update');
        Route::delete('/{complaint}', [ComplaintController::class, 'destroy'])->name('destroy');

        Route::put('/{complaint}/investigate', [ComplaintController::class, 'investigate'])->name('investigate');
        Route::put('/{complaint}/finance', [ComplaintController::class, 'financeCheck'])->name('finance');
        Route::post('/{complaint}/approve/{approval}', [ComplaintController::class, 'approve'])->name('approve');
        Route::post('/{complaint}/unapprove/{approval}', [ComplaintController::class, 'unapprove'])->name('unapprove');
        Route::put('/{complaint}/close', [ComplaintController::class, 'closeCase'])->name('close');

        Route::get('/{complaint}/pdf/complain', [ComplaintController::class, 'printComplainPdf'])->name('pdf.complain');
        Route::get('/{complaint}/pdf/closing', [ComplaintController::class, 'printClosingPdf'])->name('pdf.closing');
    });

    Route::post('/master/categories', [MasterDataController::class, 'storeCategory'])->name('master.categories.store');
    Route::post('/master/problems', [MasterDataController::class, 'storeProblem'])->name('master.problems.store');

    Route::put('/complaints/{complaint}/revise-sales', [ComplaintController::class, 'reviseSales'])->name('complaints.revise.sales');
    Route::put('/complaints/{complaint}/revise-qc', [ComplaintController::class, 'reviseQc'])->name('complaints.revise.qc');
    Route::put('/complaints/{complaint}/revise-finance', [ComplaintController::class, 'reviseFinance'])->name('complaints.revise.finance');

    // Manajemen User (Khusus Administrator)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

    // Manajemen Departemen & Hak Akses Modul
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    Route::post('/departments/permissions', [DepartmentController::class, 'syncPermissions'])->name('departments.permissions.sync');

    // Pengaturan Notifikasi (WhatsApp API & Email SMTP)
    Route::get('/notifications/settings', [NotificationSettingController::class, 'index'])->name('notifications.settings.index');
    Route::put('/notifications/settings', [NotificationSettingController::class, 'update'])->name('notifications.settings.update');
    Route::post('/notifications/settings/test-wa', [NotificationSettingController::class, 'testWhatsApp'])->name('notifications.settings.test-wa');
    Route::post('/notifications/settings/test-email', [NotificationSettingController::class, 'testEmail'])->name('notifications.settings.test-email');
});

require __DIR__.'/settings.php';
