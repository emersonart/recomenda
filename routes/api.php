<?php

use App\Http\Controllers\Api\KioskSyncController;
use App\Http\Controllers\Api\WidgetController;
use Illuminate\Support\Facades\Route;

Route::get('v1/widget/{collector:token}', [WidgetController::class, 'show'])
    ->name('api.widget.show');

Route::post('v1/widget/{collector:token}/responses', [WidgetController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('api.widget.store');

Route::post('v1/kiosk/{collector:token}/responses', KioskSyncController::class)
    ->middleware('throttle:120,1')
    ->name('api.kiosk.store');
