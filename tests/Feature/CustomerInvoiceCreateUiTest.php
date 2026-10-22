<?php

namespace Tests\Feature;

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
        $response->assertSee('credit-limit-banner', false);
        $response->assertSee('updateCreditWarning', false);
        $this->assertMatchesRegularExpression('/R\d{4,}/', $response->getContent());
        $response->assertDontSee('>NEW</span>', false);
        $response->assertSee('name="pharmacy_customer_id"', false);
        $response->assertSee('id="invoice-customer"', false);
        $response->assertSee('autofocus', false);
        $response->assertSee('name="pharmacy_doctor_id"', false);
        $response->assertSee('id="invoice-doctor"', false);
        $response->assertSee('Doctor');
        $response->assertSee('invoice-doctor', false);
        $response->assertSee('js-line-medicine', false);
        $response->assertSee('line-select-wrap', false);
        $response->assertSee('line-select-caret', false);
        $response->assertSee('Expiry Medicine');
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
        $response->assertSee('name="lines[0][hsn]"', false);
        $response->assertDontSee('>Stock</th>', false);
        $response->assertDontSee('Stock in Hand');
        $response->assertSee('>Rack</th>', false);
        $response->assertSee('name="lines[0][rack_id]"', false);
        $response->assertSee('Add a line');
        $response->assertSee('Select Holding Invoice');
        $response->assertSee('Select Customer Invoice');
        $response->assertSee('Discount Type');
        $response->assertSee('Discount Rate');
        $response->assertSee('Billed By');
        $response->assertSee('Verified By');
        $response->assertSee('Expense Amt');
        $response->assertSee('>New</a>', false);
        $response->assertSee('cci-back-btn', false);
        $response->assertSee('>Back</a>', false);
        $response->assertSee(route('customer-invoices.create'), false);
        $response->assertSee('Save');
        $response->assertSee('Save As Holding Invoice');
        $response->assertSee('Print Invoice(F10)');
        $response->assertDontSee('Customer *');
        $response->assertSee('js-line-required', false);
        $response->assertSee('data-required-label="Group"', false);
        $response->assertSee('js-open-hold-wizard', false);
        $response->assertSee("e.key === 'F10'", false);
        $response->assertSee("e.key === 'F12'", false);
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
        $response->assertDontSee('Open Search');
        $response->assertSee('js-open-stock-wizard', false);
        $response->assertSee('stock-wizard', false);
        $response->assertSee('wizard=1', false);
        $response->assertSee('product-search-enabled', false);
        $response->assertDontSee('id="product-search-enabled" value="1" checked', false);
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
        $response->assertSee('saveInvoiceAfterStockPick', false);
        $response->assertSee('forceSaveAfterStockPick', false);
        $response->assertSee('>SRate ▾</th>', false);
        $response->assertSee('/product-search', false);
        $response->assertDontSee('target="_blank">Search Stock', false);
        $response->assertSee('name="discount_type"', false);
        $response->assertSee('name="expense_amt"', false);
    }
}
