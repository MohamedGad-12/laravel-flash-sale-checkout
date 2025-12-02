<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\HoldController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('v1')->group(function () {
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::post('/holds', [HoldController::class, 'store']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/payments/webhook', [PaymentWebhookController::class, 'handle']);
});