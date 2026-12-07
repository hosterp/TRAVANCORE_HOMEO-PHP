<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DebitNoteFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_debit_note_create_assigns_dr_number_and_opens_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $listedSupplier = PharmacySupplier::query()->create([
            'name' => 'DN Listed Supplier '.uniqid(),
        ]);

        $response = $this->get(route('debit-notes.create'));
        $invoice = CustomerInvoice::query()->where('is_debit_note', true)->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertSame('plus', (string) $invoice->gst_type);
        $this->assertMatchesRegularExpression('/^DR\/\d+\/\d{4}-\d{2}$/', (string) $invoice->invoice_number);
        $response->assertRedirect(route('debit-notes.edit', $invoice));

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('DEBIT NOTE')
            ->assertSee('cci-invoice-number-chip', false)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Draft')
            ->assertSee('Posted')
            ->assertSee('Paid')
            ->assertSee('Cancelled')
            ->assertSee('Supplier')
            ->assertSee('id="invoice-supplier"', false)
            ->assertSee('id="invoice-supplier-search"', false)
            ->assertDontSee('Type to filter', false)
            ->assertSee('data-list-all-on-focus="1"', false)
            ->assertSee($listedSupplier->name)
            ->assertSee('Invoice Number')
            ->assertSee('id="source-supplier-invoice-search"', false)
            ->assertSee('autofocus', false)
            ->assertSee('name="pharmacy_supplier_id"', false)
            ->assertDontSee('id="invoice-customer-combobox"', false)
            ->assertSee('Type supplier invoice number…')
            ->assertDontSee('<select name="source_customer_invoice_id"', false)
            ->assertDontSee('id="invoice-customer"', false)
            ->assertDontSee('id="load-return-lines"', false)
            ->assertDontSee('Load Return Lines')
            ->assertDontSee('id="responsible-label"', false)
            ->assertDontSee('>GST Type</td>', false)
            ->assertDontSee('id="invoice-phone"', false)
            ->assertSee('Invoice Amt')
            ->assertSee('Delivery Date')
            ->assertSee('PO Number')
            ->assertSee('Ordered Qty')
            ->assertSee('Received Qty')
            ->assertSee('Free Qty')
            ->assertSee('Unit Price')
            ->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false)
            ->assertSee('data-create-url="'.route('masters.medicines.quick-store').'"', false)
            ->assertDontSee('Select Hold Bill')
            ->assertDontSee('id="select-hold-bill-search"', false)
            ->assertDontSee('id="hold-bill-picker"', false)
            ->assertSee('Search Stock (F3)')
            ->assertSee('js-open-stock-wizard', false)
            ->assertDontSee('customer-invoices/open-search', false)
            ->assertDontSee('Save As Hold Bill')
            ->assertDontSee('name="open_hold"', false)
            ->assertSee('Pay (F12)')
            ->assertSee('id="btn-pay-invoice"', false)
            ->assertDontSee('Post (F12)')
            ->assertDontSee('js-open-debit-post-wizard', false)
            ->assertDontSee('debit-post-password-wizard', false)
            ->assertDontSee('btn-debit-post-invoice', false)
            ->assertSee('delete-selected-line', false)
            ->assertSee('findLineRowToDelete', false)
            ->assertSee('>Remark</td>', false)
            ->assertSee('name="expense_note"', false)
            ->assertDontSee('>Discount Category</td>', false)
            ->assertDontSee('>Expense Amt</td>', false)
            ->assertSee('>Bill Discount</td>', false)
            ->assertSee('id="bill-discount"', false)
            ->assertSee('name="gst_type" value="plus"', false)
            ->assertDontSee('>Old Balance</td>', false)
            ->assertSee('name="product_search_enabled"', false)
            ->assertSee('cci-nav-confirm-modal', false)
            ->assertSee('Save this record', false)
            ->assertSee('Discard this record', false)
            ->assertSee('No records found', false)
            ->assertSee('js-cci-nav-empty', false)
            ->assertSee('data-is-debit-note="1"', false)
            ->assertSee('loadReturnLinesFromDebitSupplierInvoice', false)
            ->assertSee('summary-subtotal', false)
            ->assertSee('summary-tax', false)
            ->assertSee('summary-total', false)
            // Green required-field / yellow focus pattern shared with supplier invoices.
            ->assertSee('background-color: #dcfce7', false)
            ->assertSee('td:has(input:focus)', false);
    }

    public function test_debit_note_gst_plus_calculations_match_supplier_invoice(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'expense' => 0,
            'expense_amt' => 0,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'received_qty' => 1,
            'ordered_qty' => 0,
            'free_qty' => 0,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'unit_p' => 0,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 0,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));
        $line = $recalculated->lines->first();

        // MRP 100 × qty 1 → U Price 100; Subtotal 100; Tax 5%; Total 105
        $this->assertSame(100.0, (float) $line->unit_p);
        $this->assertSame(5.0, (float) $line->tax_amt);
        $this->assertSame(105.0, (float) $line->total);
        $this->assertSame(100.0, (float) $recalculated->subtotal);
        $this->assertSame(0.0, (float) $recalculated->discount_total);
        $this->assertSame(5.0, (float) $recalculated->tax_total);
        $this->assertSame(105.0, (float) $recalculated->total);
        $this->assertSame(105.0, (float) $recalculated->balance);
        $this->assertSame(105.0, (float) $recalculated->invoice_amount);
        $this->assertSame('plus', (string) $recalculated->gst_type);
    }

    public function test_debit_note_discount_percent_updates_unit_price_and_bill_discount_reduces_total(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'expense' => 5,
            'expense_amt' => 5,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 10,
            'received_qty' => 10,
            'mrp' => 100,
            'discount_percent' => 10,
            'tax_percent' => 5,
            'unit_p' => 1,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 0,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));
        $line = $recalculated->lines->first();

        // U Price = 90; Subtotal = 900; Tax = 45; line total = 945; bill discount 5 → 940
        $this->assertSame(90.0, (float) $line->unit_p);
        $this->assertSame(45.0, (float) $line->tax_amt);
        $this->assertSame(945.0, (float) $line->total);
        $this->assertSame(900.0, (float) $recalculated->subtotal);
        $this->assertSame(100.0, (float) $recalculated->discount_total);
        $this->assertSame(45.0, (float) $recalculated->tax_total);
        $this->assertSame(940.0, (float) $recalculated->total);
        $this->assertSame(940.0, (float) $recalculated->invoice_amount);
    }

    public function test_debit_note_save_persists_supplier_return_lines_and_totals(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN Return Supplier '.uniqid(),
        ]);
        $sourceInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 1200,
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'DN Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'DN Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_debit_note' => true,
        ]);

        $this->put(route('debit-notes.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'source_supplier_invoice_id' => $sourceInvoice->id,
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'qty' => 1,
                    'received_qty' => 1,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $invoice->refresh()->load(['lines', 'supplier', 'sourceSupplierInvoice']);
        $this->assertSame($supplier->id, (int) $invoice->pharmacy_supplier_id);
        $this->assertSame($sourceInvoice->id, (int) $invoice->source_supplier_invoice_id);
        $this->assertNull($invoice->pharmacy_customer_id);
        $this->assertTrue((bool) $invoice->is_debit_note);
        $this->assertFalse((bool) $invoice->is_credit_note);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame('plus', (string) $invoice->gst_type);
        $this->assertSame(100.0, (float) $invoice->lines->first()->unit_p);
        $this->assertSame(105.0, (float) $invoice->total);
        $this->assertSame(100.0, (float) $invoice->subtotal);
        $this->assertSame(5.0, (float) $invoice->tax_total);
        $this->assertSame(105.0, (float) $invoice->balance);
        $this->assertSame(105.0, (float) $invoice->invoice_amount);
    }

    public function test_debit_note_loads_return_lines_from_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN SI Supplier '.uniqid(),
            'mobile' => '9876543210',
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'DN SI Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN SI Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN SI Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN SI Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Return Sup Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $sourceInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'address' => 'Return Street 3',
            'total' => 500,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $sourceInvoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'S-RET-1',
            'mfd' => '02/2026',
            'received_qty' => 5,
            'ordered_qty' => 5,
            'qty' => 5,
            'mrp' => 100,
            'u_price' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'hsn' => '3004',
        ]);

        $options = $this->getJson(route('debit-notes.supplier-invoice-options', [
            'pharmacy_supplier_id' => $supplier->id,
        ]));
        $options->assertOk();
        $options->assertJsonCount(1, 'invoices');
        $options->assertJsonPath('invoices.0.id', $sourceInvoice->id);

        $response = $this->getJson(route('debit-notes.supplier-invoice-lines', [
            'supplier_invoice_id' => $sourceInvoice->id,
        ]));
        $response->assertOk();
        $response->assertJsonPath('invoice.id', $sourceInvoice->id);
        $response->assertJsonPath('invoice.pharmacy_supplier_id', $supplier->id);
        $response->assertJsonPath('invoice.number', $sourceInvoice->displayNumber());
        $response->assertJsonCount(1, 'lines');
        $response->assertJsonPath('lines.0.medicine_id', $medicine->id);
        $response->assertJsonPath('lines.0.potency_id', $potency->id);
        $response->assertJsonPath('lines.0.company_id', $company->id);
        $response->assertJsonPath('lines.0.packing_id', $packing->id);
        $response->assertJsonPath('lines.0.group_id', $group->id);
        $response->assertJsonPath('lines.0.qty', 5);
        $response->assertJsonPath('lines.0.mrp', 100);
        $response->assertJsonPath('lines.0.batch', 'S-RET-1');
        $response->assertJsonPath('lines.0.mfg', '02/2026');
        $response->assertJsonPath('lines.0.hsn', '3004');
    }

    public function test_debit_notes_menu_opens_list(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('invoices.debit-notes.index'))
            ->assertOk()
            ->assertSee('Debit Note')
            ->assertSee('New Debit Note')
            ->assertSee('Supplier Name');
    }

    public function test_debit_note_cash_pay_sets_paid_without_post_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_debit_note' => true,
            'total' => 100,
            'balance' => 100,
            'invoice_number' => 'DR/CASH'.uniqid(),
        ]);

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('Pay (F12)')
            ->assertDontSee('Post (F12)')
            ->assertDontSee('js-open-debit-post-wizard', false);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 100,
            'payment_mode' => 'cash',
            'cash_given' => 100,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $paid = $invoice->fresh();
        $this->assertSame('posted', $paid->state);
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(0.0, (float) $paid->balance);

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('invoice-form', false)
            ->assertSee('Status is Paid', false);

        $this->get(route('debit-notes.index'))
            ->assertOk()
            ->assertSee('ci-row-paid', false)
            ->assertSee('>paid</span>', false);
    }

    public function test_debit_note_credit_mode_pay_sets_paid_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN Pay Supplier '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_debit_note' => true,
            'total' => 200,
            'balance' => 200,
            'invoice_number' => 'DR/PAY'.uniqid(),
        ]);

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('Pay (F12)')
            ->assertSee('Paid')
            ->assertSee('pay-modal-form', false);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 200,
            'payment_mode' => 'cash',
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(0.0, (float) $paid->balance);

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('invoice-form', false)
            ->assertSee('Status is Paid', false);

        $this->get(route('debit-notes.index'))
            ->assertOk()
            ->assertSee('ci-row-paid', false)
            ->assertSee($paid->displayNumber(), false);
    }

    public function test_debit_note_pay_after_save_from_form_sets_paid_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN PayAfter Supplier '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'DN PayAfter Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN PayAfter Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN PayAfter Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN PayAfter Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'DN PayAfter Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'total' => 0,
            'balance' => 0,
            'invoice_number' => 'DR/PAS'.uniqid(),
        ]);

        $this->put(route('debit-notes.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'pay_after_save' => '1',
            'staff_password' => 'staff123',
            'payment_amount' => 110,
            'cash_given' => 110,
            'payment_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 110,
                'discount_percent' => 0,
                'tax_percent' => 5,
            ]],
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $paid = $invoice->fresh();
        $this->assertSame('posted', $paid->state);
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertEqualsWithDelta(0.0, (float) $paid->balance, 0.01);

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('invoice-form', false);
    }

    public function test_debit_note_posted_pay_after_save_sets_paid_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN PostedPay Supplier '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_debit_note' => true,
            'total' => 150,
            'balance' => 150,
            'invoice_number' => 'DR/PP'.uniqid(),
        ]);

        $this->put(route('debit-notes.update', $invoice), [
            'pay_after_save' => '1',
            'staff_password' => 'staff123',
            'payment_amount' => 150,
            'payment_mode' => 'cash',
            'cash_given' => 150,
            'payment_date' => now()->toDateString(),
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(0.0, (float) $paid->balance);
    }

    public function test_debit_note_product_search_and_expense_note_persist_on_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN Persist Supplier '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_debit_note' => true,
            'product_search_enabled' => false,
        ]);

        $this->put(route('debit-notes.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'product_search_enabled' => '1',
            'expense_note' => 'Return freight',
            'lines' => [],
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->product_search_enabled);
        $this->assertSame('RETURN FREIGHT', $invoice->expense_note);
    }

    public function test_debit_note_open_hold_flag_flashes_after_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'DN Hold Supplier '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_debit_note' => true,
        ]);

        $this->from(route('debit-notes.edit', $invoice))
            ->put(route('debit-notes.update', $invoice), [
                'pharmacy_supplier_id' => $supplier->id,
                'gst_type' => 'minus',
                'payment_mode' => 'cash',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'expense' => 0,
                'open_hold' => '1',
                'lines' => [],
            ])
            ->assertRedirect(route('debit-notes.edit', $invoice))
            ->assertSessionHas('open_hold', true);
    }

    public function test_cancel_debit_note_redirects_to_debit_note_tree(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
        ]);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('debit-notes.index'));

        $this->assertSame('cancelled', $invoice->fresh()->state);
    }
}
