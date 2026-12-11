<?php

use App\Http\Controllers\AttendantController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\LinkCollectorController;
use App\Http\Controllers\ResponseExportController;
use App\Http\Controllers\WebhookSettingsController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : to_route('login'))->name('home');

Route::get('t/{collector:token}', [KioskController::class, 'show'])->name('kiosk.show');
Route::post('t/{collector:token}/respostas', [KioskController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('kiosk.store');

Route::get('c/{collector:token}', [LinkCollectorController::class, 'show'])->name('survey.show');
Route::post('c/{collector:token}/respostas', [LinkCollectorController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('survey.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('responses/export', ResponseExportController::class)->name('responses.export');

    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('collectors', [CollectorController::class, 'index'])->name('collectors.index');
        Route::post('collectors', [CollectorController::class, 'store'])->name('collectors.store');
        Route::patch('collectors/{collector}', [CollectorController::class, 'update'])->name('collectors.update');
        Route::post('collectors/{collector}/token', [CollectorController::class, 'regenerateToken'])->name('collectors.token');

        Route::get('attendants', [AttendantController::class, 'index'])->name('attendants.index');
        Route::post('attendants', [AttendantController::class, 'store'])->name('attendants.store');
        Route::patch('attendants/{attendant}', [AttendantController::class, 'update'])->name('attendants.update');

        Route::get('webhooks', [WebhookSettingsController::class, 'edit'])->name('webhooks.edit');
        Route::patch('webhooks', [WebhookSettingsController::class, 'update'])->name('webhooks.update');
        Route::post('webhooks/test', [WebhookSettingsController::class, 'test'])->name('webhooks.test');
    });
});

require __DIR__.'/settings.php';
