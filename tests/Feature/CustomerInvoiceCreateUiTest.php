<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyDoctor;
use App\Models\User;
use Tests\TestCase;

class CustomerInvoiceCreateUiTest extends TestCase
{
    public function test_new_invoice_customer_defaults_to_empty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        PharmacyDoctor::query()->firstOrCreate(['name' => 'Dr. Priya Nair']);
        PharmacyDoctor::query()->firstOrCreate(['name' => 'Dr. Ramesh Kumar']);

        $this->actingAs($user);

        $response = $this->followingRedirects()->get(route('customer-invoices.create'));
        $response->assertOk();
        $response->assertSee('CASH/CREDIT TAX INVOICE');
        $response->assertSee('cci-invoice-number-chip', false);
        $response->assertSee('.cci-chip.cci-invoice-number-chip', false);
        $response->assertSee('font-size: 1.35rem !important', false);
        $response->assertSee('credit-limit-banner', false);
        // Green required-field / yellow focus pattern shared with supplier invoices.
        $response->assertSee('background-color: #dcfce7', false);
        $response->assertSee('background-color: #fef3c7', false);
        $response->assertSee('invoice-master-combobox:has(select.js-line-required)', false);
        // Optional line fields only take the yellow focus colour; they are not required.
        $response->assertSee('.js-line-batch:focus', false);
        $response->assertSee('.js-line-mfg:focus', false);
        $response->assertSee('.js-line-exp:focus', false);
        $response->assertSee('.js-line-disc:focus', false);
        $response->assertSee('.js-line-tax:focus', false);
        $response->assertSee('.js-line-hsn:focus', false);
        $response->assertSee('.js-line-rack:focus', false);
        $response->assertSee('td:has(input:focus)', false);
        $response->assertSee('updateCreditWarning', false);
        $this->assertMatchesRegularExpression('/R\d{4,}/', $response->getContent());
        $response->assertDontSee('>NEW</span>', false);
        $response->assertSee('name="pharmacy_customer_id"', false);
        $response->assertSee('id="invoice-customer"', false);
        $response->assertDontSee('invoice-customer-type-filter', false);
        $response->assertDontSee('data-customer-type="all"', false);
        $response->assertDontSee('data-customer-type="b2b"', false);
        $response->assertDontSee('data-customer-type="b2c"', false);
        $response->assertDontSee('data-customer-type="credit"', false);
        $response->assertDontSee('Show credit customers only', false);
        $response->assertDontSee('Customer type filter', false);
        $response->assertDontSee('customerMatchesTypeFilter', false);
        $response->assertSee('syncPaymentModeForCustomer', false);
        $response->assertSee("isCreditCustomer ? 'credit' : 'cash'", false);
        $response->assertSee('Keep an already-selected customer when focus left', false);
        $response->assertSee('Search Stock / invoice-line focus must not wipe', false);
        $response->assertSee('closeOpenInvoiceLookups', false);
        $response->assertSee('hideCustomerSuggestions()', false);
        $response->assertSee('closeAllOpenSuggestions', false);
        $response->assertSee('armCustomerSuggestionClickGuard', false);
        $response->assertSee('customerPointerFocus', false);
        $response->assertSee('Keyboard/Tab focus: select all. Mouse click: keep caret', false);
        $response->assertSee('cci_focus_after_stock_pick', false);
        $response->assertSee('addLineAndFocusProduct', false);
        $response->assertSee('firstEmptyLineRow', false);
        $response->assertSee('land on the next empty Product cell', false);
        $response->assertSee('keep focus on the invoice line', false);
        $response->assertSee('autofocus', false);
        $response->assertSee('name="pharmacy_doctor_id"', false);
        $response->assertSee('id="invoice-doctor"', false);
        $response->assertSee('id="invoice-doctor-search"', false);
        $response->assertSee('Doctor');
        $response->assertSee('invoice-doctor', false);
        $response->assertSee('From Doctor (visible search or hidden select), Enter/Tab jumps to first Product', false);
        $response->assertSee("target.id === 'invoice-doctor-search'", false);
        $response->assertSee(route('masters.doctors.quick-store'), false);
        $response->assertDontSee('Type to filter…', false);
        // Responsible typeahead opens only while typing and closes on blur.
        $response->assertSee('data-open-on-type-only="1"', false);
        $response->assertSee('data-close-on-blur="1"', false);
        $response->assertSee('js-line-medicine', false);
        $response->assertSee('line-select-wrap', false);
        $response->assertSee('line-select-caret', false);
        $response->assertSee('Expiry Medicine');
        $response->assertSee('id="expiry-medicine"', false);
        $response->assertSee('expiry_medicine=', false);
        $response->assertSee('stockWizardSrc', false);
        $response->assertSee('invoice-header-table', false);
        $response->assertSee('keydown', false);
        $response->assertSee('<option value="">—</option>', false);
        $response->assertDontSee('>Walk-in</option>', false);
        $response->assertSee('Dr. Priya Nair');
        $response->assertSee('Dr. Ramesh Kumar');
        $response->assertSee('>Product</th>', false);
        $response->assertSee('>Potency</th>', false);
        $response->assertSee('>Company</th>', false);
        $response->assertSee('>BATCH</th>', false);
        $response->assertSee('>MFG</th>', false);
        $response->assertSee('>EXP</th>', false);
        $response->assertSee('js-month-year', false);
        $response->assertSee('formatMonthYearValue', false);
        $response->assertSee('bindMonthYearFields', false);
        $response->assertSee('placeholder="MM/YYYY"', false);
        $response->assertDontSee('type="date" name="lines[0][exp]"', false);
        $response->assertSee('data-paid-readonly', false);
        $response->assertSee('stopImmediatePropagation', false);
        $response->assertSee('>Pack</th>', false);
        $response->assertSee('>Group</th>', false);
        $response->assertSee('>Unit TP</th>', false);
        $response->assertSee('>Unit P</th>', false);
        $response->assertSee('>Tax Amt</th>', false);
        $response->assertSee('>Hsn</th>', false);
        $response->assertSee('name="lines[0][potency_id]"', false);
        $response->assertSee('name="lines[0][company_id]"', false);
        $response->assertSee('name="lines[0][packing_id]"', false);
        $response->assertSee('name="lines[0][group_id]"', false);
        $response->assertSee(route('masters.groups.quick-store'), false);
        $response->assertSee(route('masters.medicines.quick-update', ['medicine' => '__ID__']), false);
        $response->assertSee('name="lines[0][unit_tp]"', false);
        $response->assertSee('js-line-qty', false);
        $response->assertSee('js-line-mrp', false);
        $response->assertSee('js-line-unit-tp', false);
        $response->assertSee('js-line-unit-p', false);
        $response->assertSee('js-line-tax-amt', false);
        $response->assertSee('js-line-total', false);
        $response->assertSee('summary-subtotal', false);
        $response->assertSee('lineTotals', false);
        $response->assertSee('recalcInvoice', false);
        $response->assertSee('focusNextRowProduct', false);
        $response->assertSee('js-line-rack', false);
        $response->assertSee('js-line-check', false);
        $response->assertSee('select-all-lines', false);
        $response->assertSee('delete-selected-line', false);
        $response->assertSee('findLineRowToDelete', false);
        $response->assertSee('One line per click', false);
        $response->assertSee('js-remove-line', false);
        $response->assertSee('name="lines[0][hsn]"', false);
        $response->assertDontSee('>Stock</th>', false);
        $response->assertDontSee('Stock in Hand');
        $response->assertSee('>Rack</th>', false);
        $response->assertSee('name="lines[0][rack_id]"', false);
        $response->assertSee('Add a line');
        $response->assertSee('copyCompanyFromPreviousLine', false);
        $response->assertSee('previousInvoiceLineRow', false);
        $response->assertSee('Company from previous line only after Product is entered', false);
        $response->assertDontSee('Select Holding Invoice');
        // The two bill lookups each keep their own search list.
        $response->assertSee('Select Hold Bill');
        $response->assertSee('id="select-hold-bill-search"', false);
        $response->assertSee('id="hold-bill-options"', false);
        $response->assertSee('Select Customer Invoice');
        $response->assertSee('id="select-customer-invoice-search"', false);
        // Product search shades expiring rows per the stock expiry bucket.
        $response->assertSee("tr.classList.add('ps-expiry-' + expiryState)", false);
        $response->assertSee('.ps-expiry-expired', false);
        // Product search nets off qty already on other lines before showing stock.
        $response->assertSee('function reservedQtyForStock(entryStockId)', false);
        $response->assertSee('row.pick_stock = stockLeftForPick(stock);', false);
        $response->assertSee('Number(stock.pick_stock || 0).toFixed(2)', false);
        $response->assertSee('td.textContent = availableStock.toFixed(2);', false);
        // A batch of 1 must read 1.00, not 0.00 from pre-subtracting the Qty box.
        $response->assertDontSee('availableStock - 1', false);
        // Expired batches get a light red row, read from a manually split DD/MM/YYYY.
        $response->assertSee('isExpiredBatch(stock.expiry)', false);
        $response->assertSee("tr.classList.add('row-expired')", false);
        $response->assertSee('tr.row-expired td {', false);
        $response->assertSee('#fde2e2', false);
        $response->assertSee('#991b1b', false);
        $response->assertSee('#fbcfcf', false);
        // Product search keyboard flow: Potency → Company → Qty, alerting on over-qty.
        $response->assertSee('id="product-search-alert"', false);
        $response->assertSee('showProductSearchAlert', false);
        // The pane being arrow-keyed carries the solid blue selection highlight.
        $response->assertSee('.product-search-pane:focus-within .product-search-item.is-active', false);
        $response->assertSee('Qty cannot be more than available stock (', false);
        $response->assertSee("focusProductSearchPane('potency');", false);
        $response->assertDontSee('Prefer stock qty when a brand is already selected', false);
        // The icon next to the Product Search checkbox explains those shades on
        // hover or click; the product search header carries the same legend.
        $response->assertSee('id="invoice-expiry-info"', false);
        $response->assertSee('id="invoice-expiry-legend"', false);
        $response->assertSee('id="product-search-expiry-info"', false);
        $response->assertSee('id="product-search-expiry-legend"', false);
        $response->assertSee('Expiry row colours');
        $response->assertSee('bindExpiryLegends', false);
        $response->assertSee('Discount Type');
        $response->assertSee('Discount Rate');
        $response->assertSee('Billed By');
        $response->assertSee('Verified By');
        $response->assertSee('Expense Amt');
        $response->assertSee('Old Balance');
        $response->assertSee('id="summary-old-balance"', false);
        $response->assertSee('setOldBalanceDisplay', false);
        $response->assertSee('old_balance', false);
        $response->assertSee('>New</a>', false);
        $response->assertSee('cci-back-btn', false);
        $response->assertSee('id="cci-focus-back"', false);
        $response->assertSee('Back to invoice list', false);
        $response->assertSee('>Back</a>', false);
        $response->assertSee(route('customer-invoices.index'), false);
        $response->assertSee('moveFocusBackward', false);
        $response->assertSee('prevLineField', false);
        $response->assertSee("e.key !== 'ArrowLeft'", false);
        $response->assertSee(route('customer-invoices.create'), false);
        $response->assertSee('Save');
        $response->assertSee('Save As Holding Invoice');
        $response->assertSee('id="btn-hold-invoice"', false);
        $response->assertSee('hold_after_save', false);
        $response->assertSee('Print Invoice(F10)');
        $response->assertSee('data-print-overlay="1"', false);
        $response->assertSee('openPharmacyPrintOverlay', false);
        $response->assertDontSee('Customer *');
        $response->assertSee('js-line-required', false);
        $response->assertSee('data-required-label="Group"', false);
        $response->assertSee('js-open-hold-wizard', false);
        $response->assertSee("e.key === 'F10'", false);
        $response->assertSee('setupInvoiceF12Shortcut', false);
        $response->assertSee("e.key === 'F12'", false);
        $response->assertSee("e.key === 'F2'", false);
        $response->assertSee("e.key === 'F5'", false);
        $response->assertSee("e.key === 'F6'", false);
        $response->assertSee('Pay (F12)');
        $response->assertSee('Search Stock (F3)');
        $response->assertSee('cci-work-hold-restart', false);
        $response->assertSee('cci-work-elapsed', false);
        $response->assertSee('name="timer_started_at"', false);
        $response->assertSee('initWorkHourTimer', false);
        $response->assertSee('serverTimerState', false);
        $response->assertSee('endedFlagKey', false);
        $response->assertSee('name="timer_status"', false);
        $response->assertSee('name="timer_work_ms"', false);
        $response->assertSee("state.status === 'ended'", false);
        $response->assertSee('pharmacy-stock-pick-batch', false);
        $response->assertSee('applyStockPicksToInvoice', false);
        $response->assertSee('sameProductConfiguration', false);
        $response->assertSee('findMatchingStockLine', false);
        $response->assertSee('Open Search');
        $response->assertSee('customer-invoices/open-search', false);
        $response->assertDontSee('E WayReport');
        $response->assertSee('js-open-stock-wizard', false);
        $response->assertSee('stock-wizard', false);
        $response->assertSee('wizard=1', false);
        $response->assertSee('product-search-enabled', false);
        $response->assertSee('name="product_search_enabled"', false);
        $response->assertDontSee('id="product-search-enabled" value="1" checked', false);
        $response->assertSee('name="expense_note"', false);
        $response->assertSee('id="invoice-expense-note"', false);
        $response->assertSee('js-open-verify-wizard', false);
        $response->assertSee('product-search-wizard', false);
        $response->assertSee('openProductSearch', false);
        $response->assertSee('isProductSearchEnabled', false);
        $response->assertSee('Selected Potency', false);
        $response->assertSee('Selected Item', false);
        $response->assertSee('Company / Pack / Stock', false);
        $response->assertSee('product-search-pane-brand', false);
        $response->assertSee('product-search-potency-list', false);
        $response->assertSee('handleProductSearchKeydown', false);
        $response->assertSee('advanceProductSearchEnter', false);
        $response->assertSee('moveProductSearchColumn', false);
        $response->assertSee('pickProductSearchStock', false);
        $response->assertSee('confirmProductSearchActiveStock', false);
        $response->assertSee('applyStockPicksToInvoice([pick], { close: true })', false);
        $response->assertDontSee('saveInvoiceAfterStockPick', false);
        $response->assertDontSee('forceSaveAfterStockPick', false);
        $response->assertSee('>SRate ▾</th>', false);
        $response->assertSee('/product-search', false);
        $response->assertDontSee('target="_blank">Search Stock', false);
        $response->assertSee('name="discount_type"', false);
        $response->assertSee('name="expense_amt"', false);
        $response->assertSee('cci-nav-confirm-modal', false);
        $response->assertSee('Do you want to save this record, or discard this record', false);
        $response->assertSee('cci-nav-confirm-save', false);
        $response->assertSee('cci-nav-confirm-discard', false);
        $response->assertSee('>Save this record</button>', false);
        $response->assertSee('>Discard this record</button>', false);
        $response->assertSee('setupPrevNextSavePrompt', false);
        $response->assertSee('shouldPromptBeforeLeave', false);
        $response->assertSee('isLatestInvoiceRecord', false);
        $response->assertSee('isNewCreatedNavInvoice', false);
        $response->assertSee('formDirtyForNav', false);
        $response->assertSee('markNavFormDirty', false);
        $response->assertSee('discardThenGo', false);
        $response->assertSee('saveThenGo', false);
        $response->assertSee('allowUnloadAndGo', false);
        $response->assertSee('id="cci-nav-after-save"', false);
        $response->assertSee('name="nav_after_save"', false);
        $response->assertSee('js-cci-nav-empty', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }

    public function test_search_stock_closes_open_customer_and_master_dropdowns(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('function openStockWizard', false);
        $response->assertSee('closeOpenInvoiceLookups()', false);
        $response->assertSee('hideCustomerSuggestions()', false);
        $response->assertSee('closeAllOpenSuggestions', false);
        $combobox = file_get_contents(public_path('js/pharmacy/invoice-master-combobox.js'));
        $this->assertNotFalse($combobox);
        $this->assertStringContainsString('function closeAllOpenSuggestions', $combobox);
        $this->assertStringContainsString('closeAllOpenSuggestions: closeAllOpenSuggestions', $combobox);
    }

    public function test_product_search_checkbox_persists_on_invoice_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'product_search_enabled' => false,
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'product_search_enabled' => '1',
            'expense_note' => 'Delivery charge',
            'expense_amt' => 10,
            'lines' => [],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->product_search_enabled);
        $this->assertSame('DELIVERY CHARGE', $invoice->expense_note);
        $this->assertEquals(10.0, (float) $invoice->expense_amt);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('id="product-search-enabled" value="1" checked', false);
        $edit->assertSee('DELIVERY CHARGE');
    }

    public function test_customer_invoice_form_uses_supplier_invoice_card_theme(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('CASH/CREDIT TAX INVOICE');
        $response->assertSee('cci-customer-card', false);
        $response->assertSee('cci-items-card', false);
        $response->assertSee('Customer Information');
        $response->assertSee('Items</h2>', false);
        $response->assertSee('#1a8a34', false);
        $response->assertSee('#e8f5e9', false);
        $response->assertSee('images/supplier-invoice/leaves.svg', false);
        $response->assertSee('invoice-header-table', false);
        $response->assertSee('Add a line');
        $response->assertSee('cci-topbar-right', false);
        $response->assertSee('cci-topbar-left', false);
        $html = $response->getContent();
        $rightPos = strpos($html, 'cci-topbar-right');
        $statusPos = strpos($html, 'cci-status');
        $this->assertNotFalse($rightPos);
        $this->assertNotFalse($statusPos);
        $this->assertTrue($statusPos > $rightPos, 'Status pills should render inside the right-side header cluster');
    }
}
