<?php

use App\Http\Controllers\Api\FlutterApiController;
use Illuminate\Support\Facades\Route;

/*
| Flutter / mobile API — paths match Odoo pharmacy_mgmnt/controllers/main.py
*/

Route::get('/flutter/test', [FlutterApiController::class, 'test']);

Route::prefix('flutter')->group(function () {
    Route::post('/login', [FlutterApiController::class, 'login']);
    Route::post('/get_payment_book', [FlutterApiController::class, 'getPaymentBook']);
    Route::post('/get_payment_history', [FlutterApiController::class, 'getPaymentHistory']);
    Route::post('/get_net_amount_yesterday', [FlutterApiController::class, 'getNetAmountYesterday']);
    Route::post('/get_stock', [FlutterApiController::class, 'getStock']);
    Route::post('/get_unpaid_dues', [FlutterApiController::class, 'getUnpaidDues']);
    Route::post('/get_cheques', [FlutterApiController::class, 'getCheques']);
});
