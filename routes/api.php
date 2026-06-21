<?php

use App\Http\Controllers\Api\InventoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| inventory-service API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('inventories')->group(function () {

    // CRUD standar
    Route::get('/',          [InventoryController::class, 'index']);
    Route::post('/',         [InventoryController::class, 'store']);
    Route::get('/{id}',      [InventoryController::class, 'show']);
    Route::put('/{id}',      [InventoryController::class, 'update']);
    Route::delete('/{id}',   [InventoryController::class, 'destroy']);

    // Endpoint untuk service lain (dipanggil via HTTP internal)
    Route::get('/product/{productId}',              [InventoryController::class, 'getStockByProduct']);
    Route::patch('/product/{productId}/reduce',     [InventoryController::class, 'reduceStock']);
    Route::patch('/product/{productId}/add',        [InventoryController::class, 'addStock']);
    Route::get('/product/{productId}/movements',    [InventoryController::class, 'movements']);

    // Dashboard admin
    Route::get('/report/low-stock',                 [InventoryController::class, 'lowStock']);
});
