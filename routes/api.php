<?php

use App\Http\Controllers\Api\FlutterApiController;
use Illuminate\Support\Facades\Route;

/*
| Flutter / mobile API — paths match Odoo pharmacy_mgmnt/controllers/main.py
| Prefixed with /api by bootstrap/app.php
*/

Route::get('/flutter/test', [FlutterApiController::class, 'test']);
Route::match(['get', 'post'], '/pharmacy_mgmnt/reset_quantity', [FlutterApiController::class, 'resetQuantity']);
Route::get('/pharmacy_mgmnt/auto_print_invoice/{moveId}', [FlutterApiController::class, 'autoPrintInvoice']);

Route::post('/supplier_invoice/scan', [FlutterApiController::class, 'supplierInvoiceScan']);
Route::post('/packing_slip/scan', [FlutterApiController::class, 'packingSlipScan']);

Route::prefix('flutter')->group(function () {
    Route::post('/login', [FlutterApiController::class, 'login']);

    Route::post('/get_qr_details', [FlutterApiController::class, 'getQrDetails']);
    Route::post('/get_customer_invoice_list', [FlutterApiController::class, 'getCustomerInvoiceList']);
    Route::post('/get_supplier_invoice_list', [FlutterApiController::class, 'getSupplierInvoiceList']);
    Route::post('/get_stock_list', [FlutterApiController::class, 'getStockList']);
    Route::post('/get_stock', [FlutterApiController::class, 'getStock']);
    Route::post('/get_net_amount_yesterday', [FlutterApiController::class, 'getNetAmountYesterday']);
    Route::post('/get_payment_history', [FlutterApiController::class, 'getPaymentHistory']);
    Route::post('/get_payment_book', [FlutterApiController::class, 'getPaymentBook']);
    Route::post('/get_customer_invoices', [FlutterApiController::class, 'getCustomerInvoices']);
    Route::post('/get_customer_invoice', [FlutterApiController::class, 'getCustomerInvoice']);
    Route::post('/get_customer_invoice_pdf', [FlutterApiController::class, 'getCustomerInvoicePdf']);

    Route::post('/add_to_invoice', [FlutterApiController::class, 'addToInvoice']);
    Route::post('/add_to_packing_slip', [FlutterApiController::class, 'addToPackingSlip']);
    Route::post('/add_to_supplier_invoice', [FlutterApiController::class, 'addToSupplierInvoice']);

    Route::post('/get_employee_performance', [FlutterApiController::class, 'getEmployeePerformance']);
    Route::post('/get_employee_performance_list', [FlutterApiController::class, 'getEmployeePerformanceList']);
    Route::post('/get_cheque_clearance', [FlutterApiController::class, 'getChequeClearance']);
    Route::post('/get_cheques', [FlutterApiController::class, 'getCheques']);
    Route::post('/get_unpaid_dues', [FlutterApiController::class, 'getUnpaidDues']);

    Route::post('/get_customer_payment_list', [FlutterApiController::class, 'getCustomerPaymentList']);
    Route::post('/get_customer_payments', [FlutterApiController::class, 'getCustomerPaymentList']);
    Route::post('/get_customer_payment', [FlutterApiController::class, 'getCustomerPaymentDetail']);
    Route::post('/get_customer_payment_pdf', [FlutterApiController::class, 'getCustomerPaymentPdf']);
    Route::post('/get_customer_payment_detail', [FlutterApiController::class, 'getCustomerPaymentDetail']);
    Route::post('/get_customer_open_bills', [FlutterApiController::class, 'getCustomerOpenBills']);
    Route::post('/create_customer_payment', [FlutterApiController::class, 'createCustomerPayment']);
    Route::post('/save_customer_payment', [FlutterApiController::class, 'createCustomerPayment']);
    Route::post('/process_customer_payment', [FlutterApiController::class, 'processCustomerPayment']);
    Route::post('/pay_bill', [FlutterApiController::class, 'processCustomerPayment']);
    Route::post('/action_customer_payment', [FlutterApiController::class, 'actionCustomerPayment']);
    Route::post('/customer_payment_action', [FlutterApiController::class, 'actionCustomerPayment']);
});
