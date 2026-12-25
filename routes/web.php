<?php

use App\Http\Controllers\AuditClickController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChequeEntryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AccountPeriodController;
use App\Http\Controllers\Master\BankDetailController;
use App\Http\Controllers\Master\CompanyController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\CustomerDiscountController;
use App\Http\Controllers\Master\CustomerGroupDiscountController;
use App\Http\Controllers\Master\DoctorController;
use App\Http\Controllers\Master\ExpenseTypeController;
use App\Http\Controllers\Master\FiscalYearController;
use App\Http\Controllers\Master\GroupController;
use App\Http\Controllers\Master\MasterOptionsController;
use App\Http\Controllers\Master\MedicineController;
use App\Http\Controllers\Master\PackingController;
use App\Http\Controllers\Master\PotencyController;
use App\Http\Controllers\Master\RackController;
use App\Http\Controllers\Master\ResponsibleController;
use App\Http\Controllers\Master\StockLocationController;
use App\Http\Controllers\Master\SupplierAdditionalDiscountController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\SupplierDiscountController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\PartnerPaymentController;
use App\Http\Controllers\PaymentBookController;
use App\Http\Controllers\Pharmacy\AttendanceMarkingController;
use App\Http\Controllers\Pharmacy\B2bInvoiceController;
use App\Http\Controllers\Pharmacy\CashCreditTimerLogController;
use App\Http\Controllers\Pharmacy\CreditNoteController;
use App\Http\Controllers\Pharmacy\CustomerInvoiceController;
use App\Http\Controllers\Pharmacy\DashboardCardExportController;
use App\Http\Controllers\Pharmacy\DebitNoteController;
use App\Http\Controllers\Pharmacy\EmployeeController;
use App\Http\Controllers\Pharmacy\EmployeePerformanceController;
use App\Http\Controllers\Pharmacy\EnquiryController;
use App\Http\Controllers\Pharmacy\ExpenseBookController;
use App\Http\Controllers\Pharmacy\GstTaxReportController;
use App\Http\Controllers\Pharmacy\HoldingInvoiceController;
use App\Http\Controllers\Pharmacy\InvoiceHistoryController;
use App\Http\Controllers\Pharmacy\MonthlyAttendanceReportController;
use App\Http\Controllers\Pharmacy\NetAmountReportController;
use App\Http\Controllers\Pharmacy\PackingSlipController;
use App\Http\Controllers\Pharmacy\ProductSearchController;
use App\Http\Controllers\Pharmacy\PurchaseOrderController;
use App\Http\Controllers\Pharmacy\PurchaseSalesDetailsController;
use App\Http\Controllers\Pharmacy\QuotationController;
use App\Http\Controllers\Pharmacy\SalesReportController;
use App\Http\Controllers\Pharmacy\StockEntryController;
use App\Http\Controllers\Pharmacy\StockExpiryController;
use App\Http\Controllers\Pharmacy\StockInController;
use App\Http\Controllers\Pharmacy\StockSearchController;
use App\Http\Controllers\Pharmacy\StockTransferController;
use App\Http\Controllers\Pharmacy\SupplierInvoiceController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockAlertController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/home', [DashboardController::class, 'index'])->name('pharmacy.home');
    Route::get('/home/cards/{card}/excel', [DashboardCardExportController::class, 'excel'])
        ->where('card', '[a-z0-9\-]+')
        ->name('pharmacy.home.card.excel');
    Route::get('/home/cards/{card}/pdf', [DashboardCardExportController::class, 'pdf'])
        ->where('card', '[a-z0-9\-]+')
        ->name('pharmacy.home.card.pdf');
    Route::get('/payment-book', [PaymentBookController::class, 'index'])->name('payment-book.index');
    Route::post('/payment-book/search', [PaymentBookController::class, 'search'])->name('payment-book.search');

    Route::prefix('masters')->name('masters.')->group(function () {
        Route::post('medicines/quick', [MedicineController::class, 'quickStore'])->name('medicines.quick-store');
        Route::put('medicines/{medicine}/quick', [MedicineController::class, 'quickUpdate'])->name('medicines.quick-update');
        Route::resource('medicines', MedicineController::class)->except(['show']);
        Route::post('potencies/quick', [PotencyController::class, 'quickStore'])->name('potencies.quick-store');
        Route::put('potencies/{potency}/quick', [PotencyController::class, 'quickUpdate'])->name('potencies.quick-update');
        Route::resource('potencies', PotencyController::class)->except(['show']);
        Route::post('packings/quick', [PackingController::class, 'quickStore'])->name('packings.quick-store');
        Route::put('packings/{packing}/quick', [PackingController::class, 'quickUpdate'])->name('packings.quick-update');
        Route::resource('packings', PackingController::class)->except(['show']);
        Route::post('companies/quick', [CompanyController::class, 'quickStore'])->name('companies.quick-store');
        Route::put('companies/{company}/quick', [CompanyController::class, 'quickUpdate'])->name('companies.quick-update');
        Route::resource('companies', CompanyController::class)->except(['show']);
        Route::post('racks/quick', [RackController::class, 'quickStore'])->name('racks.quick-store');
        Route::put('racks/{rack}/quick', [RackController::class, 'quickUpdate'])->name('racks.quick-update');
        Route::resource('racks', RackController::class)->except(['show']);
        Route::post('groups/quick', [GroupController::class, 'quickStore'])->name('groups.quick-store');
        Route::put('groups/{group}/quick', [GroupController::class, 'quickUpdate'])->name('groups.quick-update');
        Route::resource('groups', GroupController::class)->except(['show']);
        Route::resource('stock-locations', StockLocationController::class)->except(['show']);
        Route::get('options/{type}', MasterOptionsController::class)
            ->whereIn('type', MasterOptionsController::TYPES)
            ->name('options');
        Route::get('customers/options', [CustomerController::class, 'options'])
            ->name('customers.options');
        Route::get('customers/{customer}/credit-snapshot', [CustomerController::class, 'creditSnapshot'])
            ->name('customers.credit-snapshot');
        Route::post('customers/quick', [CustomerController::class, 'quickStore'])
            ->name('customers.quick-store');
        Route::put('customers/{customer}/quick', [CustomerController::class, 'quickUpdate'])
            ->name('customers.quick-update');
        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::post('suppliers/quick', [SupplierController::class, 'quickStore'])->name('suppliers.quick-store');
        Route::resource('suppliers', SupplierController::class)->except(['show']);
        Route::post('responsibles/quick', [ResponsibleController::class, 'quickStore'])->name('responsibles.quick-store');
        Route::resource('responsibles', ResponsibleController::class)->except(['show']);
        Route::post('doctors/quick', [DoctorController::class, 'quickStore'])->name('doctors.quick-store');
        Route::put('doctors/{doctor}/quick', [DoctorController::class, 'quickUpdate'])->name('doctors.quick-update');
        Route::resource('doctors', DoctorController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('bank-details', BankDetailController::class)->except(['show']);
        Route::post('customer-discounts/quick', [CustomerDiscountController::class, 'quickStore'])->name('customer-discounts.quick-store');
        Route::put('customer-discounts/{customer_discount}/quick', [CustomerDiscountController::class, 'quickUpdate'])->name('customer-discounts.quick-update');
        Route::resource('customer-discounts', CustomerDiscountController::class)->except(['show']);
        Route::resource('customer-group-discounts', CustomerGroupDiscountController::class)->except(['show']);
        Route::resource('supplier-discounts', SupplierDiscountController::class)->except(['show']);
        Route::resource('supplier-additional-discounts', SupplierAdditionalDiscountController::class)->except(['show']);
        Route::resource('fiscal-years', FiscalYearController::class)->except(['show']);
        Route::resource('account-periods', AccountPeriodController::class)->except(['show']);
        Route::resource('expense-types', ExpenseTypeController::class)->except(['show']);
    });

    Route::resource('expense-books', ExpenseBookController::class)->except(['show', 'store']);

    Route::get('/stock/entries', [StockEntryController::class, 'index'])->name('stock.entries.index');
    Route::get('/stock/entries/{entry_stock}/edit', [StockEntryController::class, 'edit'])->name('stock.entries.edit');
    Route::put('/stock/entries/{entry_stock}', [StockEntryController::class, 'update'])->name('stock.entries.update');
    Route::get('/stock/search', [StockSearchController::class, 'index'])->name('stock.search');
    Route::get('/product-search', [ProductSearchController::class, 'show'])->name('product-search.show');
    Route::post('/product-search/scan-qr', [ProductSearchController::class, 'scanQr'])->name('product-search.scan-qr');
    Route::get('/stock/expiry', [StockExpiryController::class, 'index'])->name('stock.expiry');
    Route::get('/stock/rack-details', [StockEntryController::class, 'rackDetails'])->name('stock.rack-details');
    Route::get('/stock/medicine-details', [StockEntryController::class, 'medicineDetails'])->name('stock.medicine-details');
    Route::get('/stock/purchase-sales', [PurchaseSalesDetailsController::class, 'index'])->name('stock.purchase-sales');
    Route::get('/stock/purchase-sales/create', [PurchaseSalesDetailsController::class, 'create'])->name('stock.purchase-sales.create');
    Route::redirect('/stock/create-order', '/purchase-orders/create')->name('stock.create-order');
    Route::resource('stock/stock-ins', StockInController::class)
        ->parameters(['stock-ins' => 'stock_in'])
        ->names('stock.stock-ins');
    Route::post('/stock/stock-ins/{stock_in}/confirm', [StockInController::class, 'confirm'])
        ->name('stock.stock-ins.confirm');
    Route::redirect('/stock/stock-in', '/stock/stock-ins')->name('stock.stock-in');
    Route::resource('stock/transfers', StockTransferController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->names('stock.transfers');
    Route::post('/stock/transfers/{transfer}/confirm', [StockTransferController::class, 'confirm'])
        ->name('stock.transfers.confirm');
    Route::post('/stock/transfers/{transfer}/mark-ready', [StockTransferController::class, 'markReady'])
        ->name('stock.transfers.mark-ready');
    Route::post('/stock/transfers/{transfer}/cancel', [StockTransferController::class, 'cancel'])
        ->name('stock.transfers.cancel');

    Route::get('/qr-code', [QrCodeController::class, 'show'])->name('qr-code.show');

    Route::get('/customer-invoices/open-search', [CustomerInvoiceController::class, 'openSearch'])
        ->name('customer-invoices.open-search');
    Route::resource('customer-invoices', CustomerInvoiceController::class)->except(['destroy']);
    Route::post('/customer-invoices/{customer_invoice}/verify', [CustomerInvoiceController::class, 'verify'])->name('customer-invoices.verify');
    Route::post('/customer-invoices/{customer_invoice}/lines/restock', [CustomerInvoiceController::class, 'restockLines'])->name('customer-invoices.lines.restock');
    Route::post('/customer-invoices/{customer_invoice}/hold', [CustomerInvoiceController::class, 'hold'])->name('customer-invoices.hold');
    Route::post('/customer-invoices/{customer_invoice}/cancel', [CustomerInvoiceController::class, 'cancel'])->name('customer-invoices.cancel');
    Route::post('/customer-invoices/{customer_invoice}/rebill', [CustomerInvoiceController::class, 'rebill'])->name('customer-invoices.rebill');
    Route::post('/customer-invoices/{customer_invoice}/discard', [CustomerInvoiceController::class, 'discard'])->name('customer-invoices.discard');
    Route::post('/customer-invoices/{customer_invoice}/post', [CustomerInvoiceController::class, 'post'])->name('customer-invoices.post');
    Route::post('/customer-invoices/{customer_invoice}/pay', [CustomerInvoiceController::class, 'pay'])->name('customer-invoices.pay');
    Route::get('/customer-invoices/{customer_invoice}/print', [CustomerInvoiceController::class, 'print'])->name('customer-invoices.print');
    Route::post('/customer-invoices/{customer_invoice}/add-lines-from/{source}', [CustomerInvoiceController::class, 'addLinesFrom'])
        ->name('customer-invoices.add-lines-from');
    Route::get('/customer-invoices/{customer_invoice}/e-way-report', [CustomerInvoiceController::class, 'eWayReport'])
        ->name('customer-invoices.e-way-report');

    Route::get('/holding-invoices/options', [HoldingInvoiceController::class, 'options'])
        ->name('holding-invoices.options');
    Route::resource('holding-invoices', HoldingInvoiceController::class)->except(['destroy']);
    Route::post('/holding-invoices/{holding_invoice}/import-to-invoice', [HoldingInvoiceController::class, 'importToInvoice'])
        ->name('holding-invoices.import-to-invoice');
    Route::post('/holding-invoices/{holding_invoice}/confirm-save', [HoldingInvoiceController::class, 'confirmSave'])
        ->name('holding-invoices.confirm-save');
    Route::post('/holding-invoices/{holding_invoice}/lines/restock', [HoldingInvoiceController::class, 'restockLines'])
        ->name('holding-invoices.lines.restock');
    Route::resource('b2b-invoices', B2bInvoiceController::class)->except(['destroy']);
    Route::post('/b2b-invoices/{b2b_invoice}/lines/restock', [B2bInvoiceController::class, 'restockLines'])
        ->name('b2b-invoices.lines.restock');
    Route::post('/b2b-invoices/{b2b_invoice}/rebill', [B2bInvoiceController::class, 'rebill'])
        ->name('b2b-invoices.rebill');
    Route::resource('packing-slips', PackingSlipController::class)->except(['destroy']);
    Route::post('/packing-slips/{packing_slip}/lines/restock', [PackingSlipController::class, 'restockLines'])
        ->name('packing-slips.lines.restock');
    Route::post('/packing-slips/{packing_slip}/confirm-save', [PackingSlipController::class, 'confirmSave'])
        ->name('packing-slips.confirm-save');
    Route::post('/packing-slips/{packing_slip}/import-to-invoice', [PackingSlipController::class, 'importToInvoice'])
        ->name('packing-slips.import-to-invoice');
    Route::resource('quotations', QuotationController::class)->except(['destroy']);
    Route::post('/quotations/{quotation}/lines/restock', [QuotationController::class, 'restockLines'])
        ->name('quotations.lines.restock');
    Route::post('/quotations/{quotation}/import-to-invoice', [QuotationController::class, 'importToInvoice'])->name('quotations.import-to-invoice');
    Route::get('/credit-notes/supplier-invoice-options', [CreditNoteController::class, 'supplierInvoiceOptions'])->name('credit-notes.supplier-invoice-options');
    Route::get('/credit-notes/supplier-invoice-lines', [CreditNoteController::class, 'supplierInvoiceLines'])->name('credit-notes.supplier-invoice-lines');
    Route::resource('credit-notes', CreditNoteController::class)->except(['destroy']);
    Route::get('/credit-notes/{credit_note}/print', [CreditNoteController::class, 'print'])->name('credit-notes.print');
    Route::post('/credit-notes/{credit_note}/lines/restock', [CreditNoteController::class, 'restockLines'])->name('credit-notes.lines.restock');
    Route::post('/credit-notes/{credit_note}/post', [CreditNoteController::class, 'post'])->name('credit-notes.post');
    Route::post('/credit-notes/{credit_note}/import-to-invoice', [CreditNoteController::class, 'importToInvoice'])
        ->name('credit-notes.import-to-invoice');

    Route::get('/debit-notes/supplier-invoice-options', [DebitNoteController::class, 'supplierInvoiceOptions'])->name('debit-notes.supplier-invoice-options');
    Route::get('/debit-notes/supplier-invoice-lines', [DebitNoteController::class, 'supplierInvoiceLines'])->name('debit-notes.supplier-invoice-lines');
    Route::resource('debit-notes', DebitNoteController::class)->except(['destroy']);
    Route::post('/debit-notes/{debit_note}/lines/restock', [DebitNoteController::class, 'restockLines'])->name('debit-notes.lines.restock');
    Route::post('/debit-notes/{debit_note}/post', [DebitNoteController::class, 'post'])->name('debit-notes.post');

    // Nav aliases used by layout
    Route::redirect('/invoices/customer', '/customer-invoices')->name('invoices.customer.index');
    Route::redirect('/invoices/holding', '/holding-invoices')->name('invoices.holding.index');
    Route::redirect('/invoices/b2b', '/b2b-invoices')->name('invoices.b2b.index');
    Route::redirect('/invoices/packing', '/packing-slips')->name('invoices.packing.index');
    Route::redirect('/invoices/quotation', '/quotations')->name('invoices.quotation.index');
    Route::redirect('/invoices/credit-notes', '/credit-notes')->name('invoices.credit-notes.index');
    Route::redirect('/invoices/debit-notes', '/debit-notes')->name('invoices.debit-notes.index');
    Route::get('/invoices/timer-logs', [CashCreditTimerLogController::class, 'index'])->name('invoices.timer-logs.index');
    Route::get('/invoices/timer-logs/{timer_log}', [CashCreditTimerLogController::class, 'show'])->name('invoices.timer-logs.show');

    Route::get('/supplier-invoices/previous-options', [SupplierInvoiceController::class, 'previousOptions'])->name('supplier-invoices.previous-options');
    Route::get('/supplier-invoices/open-search', [SupplierInvoiceController::class, 'openSearch'])->name('supplier-invoices.open-search');
    Route::get('/supplier-invoices/bill-details', [SupplierInvoiceController::class, 'billDetails'])->name('supplier-invoices.bill-details');
    Route::get('/supplier-invoices/bill-details/create', [SupplierInvoiceController::class, 'billDetailsCreate'])
        ->name('supplier-invoices.bill-details.create');
    Route::put('/supplier-invoices/bill-details/{supplier_invoice}', [SupplierInvoiceController::class, 'billDetailsUpdate'])
        ->name('supplier-invoices.bill-details.update');
    Route::get('/supplier-invoices/bill-details/{supplier_invoice}', [SupplierInvoiceController::class, 'billDetailsShow'])
        ->name('supplier-invoices.bill-details.show');
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
    Route::get('/purchase-orders/options', [PurchaseOrderController::class, 'options'])->name('purchase-orders.options');
    Route::get('/purchase-orders/purchase-history', [PurchaseOrderController::class, 'purchaseHistory'])->name('purchase-orders.purchase-history');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::get('/purchase-orders/{purchase_order}/copy-lines', [PurchaseOrderController::class, 'copyLines'])->name('purchase-orders.copy-lines');
    Route::get('/purchase-orders/{purchase_order}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::post('/purchase-orders/{purchase_order}/purchase', [PurchaseOrderController::class, 'purchase'])->name('purchase-orders.purchase');
    Route::post('/purchase-orders/{purchase_order}/lines/from-history', [PurchaseOrderController::class, 'addLineFromHistory'])->name('purchase-orders.lines.from-history');
    Route::post('/purchase-orders/{purchase_order}/lines', [PurchaseOrderController::class, 'addLine'])->name('purchase-orders.lines.store');
    Route::patch('/purchase-orders/{purchase_order}/lines/{line}', [PurchaseOrderController::class, 'updateLine'])->name('purchase-orders.lines.update');
    Route::delete('/purchase-orders/{purchase_order}/lines/{line}', [PurchaseOrderController::class, 'destroyLine'])->name('purchase-orders.lines.destroy');
    Route::get('/purchase-orders/{purchase_order}/print-pdf', [PurchaseOrderController::class, 'printPdf'])->name('purchase-orders.print-pdf');
    Route::get('/purchase-orders/{purchase_order}/print-excel', [PurchaseOrderController::class, 'printExcel'])->name('purchase-orders.print-excel');
    Route::resource('supplier-invoices', SupplierInvoiceController::class)->except(['destroy']);
    Route::get('/supplier-invoices/{supplier_invoice}/print', [SupplierInvoiceController::class, 'print'])->name('supplier-invoices.print');
    Route::get('/supplier-invoices/{supplier_invoice}/preview', [SupplierInvoiceController::class, 'preview'])->name('supplier-invoices.preview');
    Route::get('/supplier-invoices/{supplier_invoice}/copy-lines', [SupplierInvoiceController::class, 'copyLines'])->name('supplier-invoices.copy-lines');
    Route::post('/supplier-invoices/{supplier_invoice}/add-lines-from/{source}', [SupplierInvoiceController::class, 'addLinesFrom'])
        ->name('supplier-invoices.add-lines-from');
    Route::post('/supplier-invoices/{supplier_invoice}/post', [SupplierInvoiceController::class, 'post'])->name('supplier-invoices.post');
    Route::post('/supplier-invoices/{supplier_invoice}/pay', [SupplierInvoiceController::class, 'pay'])->name('supplier-invoices.pay');
    Route::post('/supplier-invoices/{supplier_invoice}/cancel', [SupplierInvoiceController::class, 'cancel'])->name('supplier-invoices.cancel');
    Route::post('/supplier-invoices/{supplier_invoice}/discard', [SupplierInvoiceController::class, 'discard'])->name('supplier-invoices.discard');
    Route::post('/supplier-invoices/{supplier_invoice}/group-discount', [SupplierInvoiceController::class, 'groupDiscount'])->name('supplier-invoices.group-discount');
    Route::get('/supplier-invoices/{supplier_invoice}/lines/{line}/qr', [SupplierInvoiceController::class, 'downloadQr'])->name('supplier-invoices.qr');

    Route::get('/partner-payments/customers/{pharmacy_customer}/invoices', [PartnerPaymentController::class, 'customerInvoices'])
        ->name('partner-payments.customer-invoices');
    Route::get('/partner-payments/customers/{pharmacy_customer}/history', [PartnerPaymentController::class, 'customerHistory'])
        ->name('partner-payments.customer-history');
    Route::get('/partner-payments/customers/{pharmacy_customer}/history-fragment', [PartnerPaymentController::class, 'customerHistoryFragment'])
        ->name('partner-payments.customer-history-fragment');
    Route::resource('partner-payments', PartnerPaymentController::class);
    Route::get('/partner-payments/{partner_payment}/print', [PartnerPaymentController::class, 'print'])->name('partner-payments.print');
    Route::post('/partner-payments/{partner_payment}/allocate', [PartnerPaymentController::class, 'allocate'])->name('partner-payments.allocate');
    Route::post('/partner-payments/{partner_payment}/confirm', [PartnerPaymentController::class, 'confirm'])->name('partner-payments.confirm');
    Route::post('/partner-payments/{partner_payment}/cancel', [PartnerPaymentController::class, 'cancel'])->name('partner-payments.cancel');
    Route::post('/partner-payments/{partner_payment}/bounce', [PartnerPaymentController::class, 'bounce'])->name('partner-payments.bounce');
    Route::post('/partner-payments/{partner_payment}/clear-cheque', [PartnerPaymentController::class, 'clearCheque'])->name('partner-payments.clear-cheque');
    Route::resource('cheque-entries', ChequeEntryController::class);
    Route::post('/cheque-entries/{cheque_entry}/post', [ChequeEntryController::class, 'post'])->name('cheque-entries.post');
    Route::post('/cheque-entries/{cheque_entry}/clear', [ChequeEntryController::class, 'clear'])->name('cheque-entries.clear');
    Route::post('/cheque-entries/{cheque_entry}/bounce', [ChequeEntryController::class, 'bounce'])->name('cheque-entries.bounce');

    Route::get('/reports/tax', [GstTaxReportController::class, 'index'])->name('reports.tax');
    Route::get('/reports/tax/pdf', [GstTaxReportController::class, 'pdf'])->name('reports.tax.pdf');
    Route::get('/reports/tax/excel', [GstTaxReportController::class, 'excel'])->name('reports.tax.excel');
    Route::get('/reports/tax/export', [GstTaxReportController::class, 'excel'])->name('reports.tax.export');
    Route::get('/reports/purchase-tax', [GstTaxReportController::class, 'purchase'])->name('reports.purchase-tax');
    Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
    Route::get('/reports/sales/excel', [SalesReportController::class, 'excel'])->name('reports.sales.excel');
    Route::get('/reports/sales/pdf', [SalesReportController::class, 'pdf'])->name('reports.sales.pdf');
    Route::get('/reports/sales/csv', [SalesReportController::class, 'csv'])->name('reports.sales.csv');
    Route::get('/reports/net-amount', [NetAmountReportController::class, 'index'])->name('reports.net-amount');
    Route::get('/reports/net-amount/{bucket}', [NetAmountReportController::class, 'details'])
        ->whereIn('bucket', ['you_gave', 'you_got'])
        ->name('reports.net-amount.details');
    Route::get('/reports/expense-book', [ReportController::class, 'expenseBook'])->name('reports.expense-book');
    Route::get('/reports/expense-types', [ReportController::class, 'expenseTypes'])->name('reports.expense-types');
    Route::get('/reports/customer-invoices', [ReportController::class, 'customerInvoices'])->name('reports.customer-invoices');
    Route::get('/reports/customer-invoices/print', [ReportController::class, 'customerInvoicesPrint'])->name('reports.customer-invoices.print');
    Route::get('/reports/supplier-invoices', [ReportController::class, 'supplierInvoices'])->name('reports.supplier-invoices');
    Route::get('/reports/supplier-invoices/print', [ReportController::class, 'supplierInvoicesPrint'])->name('reports.supplier-invoices.print');
    Route::get('/reports/customer-pending-invoices', [ReportController::class, 'customerPendingInvoices'])->name('reports.customer-pending-invoices');
    Route::get('/reports/customer-pending-invoices/view', [ReportController::class, 'customerPendingInvoicesView'])->name('reports.customer-pending-invoices.view');
    Route::get('/reports/customer-pending-invoices/print', [ReportController::class, 'customerPendingInvoicesPrint'])->name('reports.customer-pending-invoices.print');
    Route::get('/reports/purchase', [ReportController::class, 'purchase'])->name('reports.purchase');
    Route::get('/reports/purchase/view', [ReportController::class, 'purchaseView'])->name('reports.purchase.view');
    Route::get('/reports/purchase/print', [ReportController::class, 'purchasePrint'])->name('reports.purchase.print');
    Route::get('/reports/purchase/excel', [ReportController::class, 'purchaseExcel'])->name('reports.purchase.excel');
    Route::get('/reports/cashbook', [ReportController::class, 'cashbook'])->name('reports.cashbook');
    Route::get('/reports/cashbook/print', [ReportController::class, 'cashbookPrint'])->name('reports.cashbook.print');
    Route::get('/reports/customer-payments', [ReportController::class, 'customerPayments'])->name('reports.customer-payments');
    Route::get('/reports/customer-payments/print', [ReportController::class, 'customerPaymentsPrint'])->name('reports.customer-payments.print');

    Route::get('/invoice-history', [InvoiceHistoryController::class, 'index'])->name('invoice-history.index');
    Route::get('/invoice-history/open', [InvoiceHistoryController::class, 'open'])->name('invoice-history.open');
    Route::get('/invoice-history/list', [InvoiceHistoryController::class, 'list'])->name('invoice-history.list');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    Route::get('/attendance-marking', [AttendanceMarkingController::class, 'index'])->name('attendance-marking.index');
    Route::post('/attendance-marking', [AttendanceMarkingController::class, 'store'])->name('attendance-marking.store');
    Route::post('/attendance-marking/load-employees', [AttendanceMarkingController::class, 'loadEmployees'])->name('attendance-marking.load-employees');
    Route::post('/attendance-marking/approve-all', [AttendanceMarkingController::class, 'approveAll'])->name('attendance-marking.approve-all');
    Route::post('/attendance-marking/{attendance}/approve', [AttendanceMarkingController::class, 'approveLine'])->name('attendance-marking.approve-line');
    Route::delete('/attendance-marking/{attendance}', [AttendanceMarkingController::class, 'destroyLine'])->name('attendance-marking.destroy-line');
    Route::get('/monthly-attendance-report', [MonthlyAttendanceReportController::class, 'index'])->name('monthly-attendance-report.index');
    Route::get('/monthly-attendance-report/view', [MonthlyAttendanceReportController::class, 'view'])->name('monthly-attendance-report.view');
    Route::get('/monthly-attendance-report/print', [MonthlyAttendanceReportController::class, 'print'])->name('monthly-attendance-report.print');

    Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::get('/enquiries/create', [EnquiryController::class, 'create'])->name('enquiries.create');
    Route::get('/enquiries/{enquiry}/edit', [EnquiryController::class, 'edit'])->name('enquiries.edit');
    Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
    Route::post('/enquiries/{enquiry}/order', [EnquiryController::class, 'order'])->name('enquiries.order');
    Route::post('/enquiries/{enquiry}/purchased', [EnquiryController::class, 'purchased'])->name('enquiries.purchased');
    Route::get('/enquiries/{enquiry}/print-excel', [EnquiryController::class, 'printExcel'])->name('enquiries.print-excel');
    Route::get('/enquiries/{enquiry}/print-pdf', [EnquiryController::class, 'printPdf'])->name('enquiries.print-pdf');

    Route::get('/unpaid-dues', [StockAlertController::class, 'unpaidDues'])->name('unpaid-dues.index');
    Route::get('/employee-performance', [EmployeePerformanceController::class, 'index'])->name('employee-performance.index');
    Route::get('/employee-performance/kpi', [EmployeePerformanceController::class, 'kpi'])->name('employee-performance.kpi');
    Route::get('/employee-performance/{user}/bills', [EmployeePerformanceController::class, 'bills'])->name('employee-performance.bills');
    Route::get('/stock-alerts', [StockAlertController::class, 'lowStock'])->name('stock-alerts.index');
    Route::get('/stock-alerts/expired', [StockAlertController::class, 'expired'])->name('stock-alerts.expired');
    Route::get('/stock-alerts/nearest', [StockAlertController::class, 'nearest'])->name('stock-alerts.nearest');
    Route::get('/stock-alerts/item-to-expire', [StockAlertController::class, 'itemToExpire'])->name('stock-alerts.item-to-expire');
    Route::get('/stock-alerts/low-stock', [StockAlertController::class, 'lowStock'])->name('stock-alerts.low-stock');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::post('/audit-clicks', [AuditClickController::class, 'store'])->name('audit-clicks.store');
});
