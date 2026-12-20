<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/demo/client/client-1');
});

Route::prefix('demo')->group(function () {
    Route::get('/client/{slug}', [DemoController::class, 'client'])
        ->name('demo.client.orders');

    Route::get('/manager', [DemoController::class, 'manager'])
        ->name('demo.manager.orders');
});
