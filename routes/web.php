<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\ManagerOrderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController;

Route::view('/', 'home')->name('home');

Route::prefix('demo')->group(function () {
    // Кабинет клиента: только чтение. Изменяющих маршрутов здесь быть не должно.
    Route::get('/client/{client}', [DemoController::class, 'client'])
        ->whereNumber('client')
        ->name('demo.client.orders');

    // {order:number} ищет заказ по номеру, scopeBindings() — только среди заказов этого клиента.
    Route::get('/client/{client}/orders/{order:number}', [DemoController::class, 'order'])
        ->whereNumber('client')
        ->scopeBindings()
        ->name('demo.client.order');
	
	// Только версия заказа для polling. GET, чужой заказ даёт 404 (scopeBindings).
    Route::get('/client/{client}/orders/{order:number}/state', [DemoController::class, 'orderState'])
        ->whereNumber('client')
        ->scopeBindings()
        ->name('demo.client.order.state');

	// PDF-счёт. GET, чужой заказ даёт 404 (scopeBindings).
    Route::get('/client/{client}/orders/{order:number}/invoice', [InvoiceController::class, 'download'])
        ->whereNumber('client')
        ->scopeBindings()
        ->name('demo.client.order.invoice');

    // Кабинет менеджера: все изменяющие маршруты живут только здесь.
    Route::get('/manager', [DemoController::class, 'manager'])
        ->name('demo.manager.orders');

    Route::get('/manager/orders/{order:number}', [ManagerOrderController::class, 'show'])
        ->name('demo.manager.order');

    Route::post('/manager/orders/{order:number}/processing-status', [ManagerOrderController::class, 'updateProcessing'])
        ->name('demo.manager.order.processing');

    Route::post('/manager/orders/{order:number}/payment-status', [ManagerOrderController::class, 'updatePayment'])
        ->name('demo.manager.order.payment');

    Route::post('/manager/orders/{order:number}/note', [ManagerOrderController::class, 'updateNote'])
        ->name('demo.manager.order.note');

    // scopeBindings(): позиция ищется только среди позиций этого заказа, иначе 404.
    Route::post('/manager/orders/{order:number}/items/{item}', [ManagerOrderController::class, 'updateItem'])
        ->scopeBindings()
        ->name('demo.manager.order.item');
});