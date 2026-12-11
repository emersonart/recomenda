<?php

use App\Http\Controllers\Api\WidgetController;
use Illuminate\Support\Facades\Route;

Route::get('v1/widget/{collector:token}', [WidgetController::class, 'show'])
    ->name('api.widget.show');

Route::post('v1/widget/{collector:token}/responses', [WidgetController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('api.widget.store');
