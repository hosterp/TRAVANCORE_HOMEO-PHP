<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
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

class CreditNoteFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_credit_note_create_assigns_cr_number_and_opens_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('credit-notes.create'));
        $invoice = CustomerInvoice::query()->where('is_credit_note', true)->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^CR\/\d+\/\d{4}-\d{2}$/', (string) $invoice->invoice_number);
        $response->assertRedirect(route('credit-notes.edit', $invoice));

        $this->get(route('credit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('CREDIT NOTE')
            ->assertSee('cci-invoice-number-chip', false)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Draft')
            ->assertSee('Posted')
            ->assertSee('Paid')
            ->assertSee('Cancelled')
            ->assertSee('Customer')
            ->assertSee('id="invoice-customer"', false)
            ->assertSee('id="invoice-customer-search"', false)
            ->assertDontSee('invoice-customer-type-filter', false)
            ->assertDontSee('name="pharmacy_supplier_id"', false)
            ->assertDontSee('id="invoice-supplier"', false)
            ->assertDontSee('>Supplier</td>', false)
            ->assertDontSee('>Supplier Invoice</td>', false)
            ->assertDontSee('Returned from Supplier Invoice', false)
            ->assertDontSee('id="load-return-lines"', false)
            ->assertDontSee('Load Return Lines')
            ->assertDontSee('>Expiry Medicine</td>', false)
            ->assertDontSee('id="expiry-medicine"', false)
            ->assertDontSee('<select name="source_supplier_invoice_id"', false)
            ->assertSee('Doctor')
            ->assertSee('id="invoice-doctor"', false)
            ->assertSee('id="invoice-doctor-search"', false)
            ->assertSee('data-create-url="'.route('masters.doctors.quick-store').'"', false)
            ->assertSee('type="hidden" name="source_supplier_invoice_id"', false)
            ->assertDontSee('invoice-customer-type-filter', false)
            ->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false)
            ->assertSee('id="hold-bill-picker"', false)
            ->assertSee('data-caption="Select Hold Bill"', false)
            ->assertDontSee('id="customer-invoice-picker"', false)
            ->assertDontSee('id="select-hold-bill-search"', false)
            ->assertSee('Search Stock (F3)')
            ->assertSee('js-open-stock-wizard', false)
            ->assertDontSee('customer-invoices/open-search', false)
            ->assertSee('Save As Hold Bill')
            ->assertSee('id="btn-hold-invoice"', false)
            ->assertSee('hold_after_save', false)
            ->assertSee('Pay (F12)')
            ->assertSee('id="btn-pay-invoice-cn"', false)
            ->assertSee('pay-modal-form', false)
            ->assertSee('pay-password-wizard', false)
            ->assertSee('pharmacyPayFlow', false)
            ->assertDontSee('Post (F12)')
            ->assertDontSee('js-open-credit-post-wizard', false)
            ->assertDontSee('credit-post-password-wizard', false)
            ->assertDontSee('btn-credit-post-invoice', false)
            ->assertDontSee('formaction="'.route('credit-notes.post', $invoice).'"', false)
            ->assertSee('delete-selected-line', false)
            ->assertSee('findLineRowToDelete', false)
            ->assertDontSee('>Expense</td>', false)
            ->assertDontSee('>Expense Amt</td>', false)
            ->assertSee('name="product_search_enabled"', false)
            ->assertSee('cci-nav-confirm-modal', false)
            ->assertSee('Save this record', false)
            ->assertSee('Discard this record', false)
            ->assertSee('No records found', false)
            ->assertSee('js-cci-nav-empty', false)
            ->assertSee('GST MINUS')
            ->assertSee('data-is-credit-note="1"', false)
            ->assertSee('summary-subtotal', false)
            ->assertSee('summary-tax', false)
            ->assertSee('summary-total', false)
            ->assertSee('summary-balance', false)
            // Green required-field / yellow focus pattern shared with supplier invoices.
            ->assertSee('background-color: #dcfce7', false)
            ->assertSee('td:has(input:focus)', false);
    }

    public function test_credit_note_gst_minus_calculations_match_odoo(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
            'expense' => 0,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 12,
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

        $this->assertSame(1200.0, (float) $line->total);
        $this->assertSame(-1142.86, (float) $recalculated->subtotal);
        $this->assertSame(-57.14, (float) $recalculated->tax_total);
        $this->assertSame(-1200.0, (float) $recalculated->total);
        $this->assertSame(-1200.0, (float) $recalculated->balance);
    }

    public function test_credit_note_save_persists_customer_return_lines_and_totals(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN Return Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CN Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CN Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CN Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CN Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'WARTONIP '.uniqid(),
            'can_be_purchased' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 20,
            'item_qty' => 20,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'CN-SI-1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'entry_stock_id' => $stock->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'qty' => 12,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $invoice->refresh()->load(['lines', 'customer']);
        $this->assertSame($customer->id, (int) $invoice->pharmacy_customer_id);
        $this->assertNull($invoice->pharmacy_supplier_id);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame(-1200.0, (float) $invoice->total);
        $this->assertSame(-1142.86, (float) $invoice->subtotal);
        $this->assertSame(-57.14, (float) $invoice->tax_total);
        $this->assertSame(-1200.0, (float) $invoice->balance);
        $this->assertSame(20.0, (float) $stock->fresh()->stock);
    }

    public function test_credit_note_loads_return_lines_from_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'CN SI Supplier '.uniqid(),
            'address' => 'Return Lane 9',
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CN SI Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CN SI Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CN SI Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CN SI Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Return Med '.uniqid(),
            'can_be_purchased' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $sourceInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'address' => 'Return Lane 9',
            'total' => 500,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $sourceInvoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'B-RET-1',
            'mfd' => '01/2026',
            'received_qty' => 5,
            'ordered_qty' => 5,
            'qty' => 5,
            'mrp' => 100,
            'u_price' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'grand_total' => 500,
            'hsn' => '3004',
        ]);

        $options = $this->getJson(route('credit-notes.supplier-invoice-options', [
            'pharmacy_supplier_id' => $supplier->id,
        ]));
        $options->assertOk();
        $options->assertJsonCount(1, 'invoices');
        $options->assertJsonPath('invoices.0.id', $sourceInvoice->id);

        $response = $this->getJson(route('credit-notes.supplier-invoice-lines', [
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
        $response->assertJsonPath('lines.0.batch', 'B-RET-1');
        $response->assertJsonPath('lines.0.mfg', '01/2026');
        $response->assertJsonPath('lines.0.hsn', '3004');
    }

    public function test_credit_notes_menu_opens_list(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('invoices.credit-notes.index'))
            ->assertOk()
            ->assertSee('Credit Note')
            ->assertSee('New Credit Note')
            ->assertSee('Customer Name');
    }

    public function test_credit_note_cash_pay_sets_paid_without_post_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $draft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_credit_note' => true,
            'total' => -100,
            'balance' => -100,
            'invoice_number' => 'CR/CASH'.uniqid(),
        ]);

        $this->get(route('credit-notes.edit', $draft))
            ->assertOk()
            ->assertSee('Pay (F12)')
            ->assertSee('id="btn-pay-invoice-cn"', false)
            ->assertSee('pay-modal-form', false)
            ->assertSee('pay-password-wizard', false)
            ->assertSee('handleF12', false)
            ->assertSee('pay_after_save', false)
            ->assertDontSee('Post (F12)')
            ->assertDontSee('js-open-credit-post-wizard', false)
            ->assertDontSee('credit-post-password-wizard', false);

        // Posted unpaid stays editable for Pay (no Post button).
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_note' => true,
            'total' => -100,
            'balance' => -100,
            'invoice_number' => 'CR/PAY'.uniqid(),
        ]);

        $edit = $this->get(route('credit-notes.edit', $invoice));
        $edit->assertOk()
            ->assertSee('Pay (F12)')
            ->assertSee('pay-modal-form', false)
            ->assertSee('name="payment_amount"', false)
            ->assertSee('value="100.00"', false)
            ->assertDontSee('Post (F12)');

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 100,
            'payment_mode' => 'cash',
            'cash_given' => 100,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])
            ->assertRedirect(route('credit-notes.edit', $invoice))
            ->assertSessionHas('print_after_pay_id', $invoice->id);

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(0.0, (float) $paid->balance);

        $createPath = parse_url(route('credit-notes.create'), PHP_URL_PATH);
        $printPath = rtrim((string) parse_url(route('credit-notes.print', $paid), PHP_URL_PATH), '/');

        // Same request cycle as the browser: pay flashes print_after_pay_id, then edit renders overlay.
        $afterPay = $this->get(route('credit-notes.edit', $paid));
        $afterPay->assertOk()
            ->assertSee('invoice-form', false)
            ->assertSee('id="pay-print-overlay"', false)
            ->assertSee('data-new-invoice-url="'.$createPath.'"', false)
            ->assertSee('dismissPayPrintOverlay', false)
            ->assertSee('closePrintOverlayAndOpenNewInvoice', false);

        $this->assertStringContainsString(
            'data-auto-print-path="'.$printPath.'?html=1&amp;from_pay=1"',
            $afterPay->getContent()
        );
    }

    public function test_credit_note_posted_pay_after_save_sets_paid_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN PostedPay Customer '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_note' => true,
            'total' => -150,
            'balance' => -150,
            'invoice_number' => 'CR/PAS'.uniqid(),
        ]);

        // F12 password submit → pay_after_save on posted unpaid credit note.
        $this->put(route('credit-notes.update', $invoice), [
            'pay_after_save' => '1',
            'staff_password' => 'staff123',
            'payment_amount' => 150,
            'payment_mode' => 'cash',
            'cash_given' => 150,
            'payment_date' => now()->toDateString(),
        ])
            ->assertRedirect(route('credit-notes.edit', $invoice))
            ->assertSessionHas('print_after_pay_id', $invoice->id);

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->payment_state);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(0.0, (float) $paid->balance);
    }

    public function test_credit_notes_create_opens_fresh_draft_after_pay_flow(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $before = CustomerInvoice::query()->where('is_credit_note', true)->count();

        $response = $this->get(route('credit-notes.create'));
        $invoice = CustomerInvoice::query()->where('is_credit_note', true)->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertSame($before + 1, CustomerInvoice::query()->where('is_credit_note', true)->count());
        $this->assertSame('draft', $invoice->state);
        $response->assertRedirect(route('credit-notes.edit', $invoice));
        $response->assertSessionHas('fresh_bill', true);
    }

    public function test_credit_note_post_requires_staff_password_and_returns_to_tree(): void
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
            'is_credit_note' => true,
            'total' => 100,
        ]);

        $this->post(route('credit-notes.post', $invoice), [
            'password' => 'wrong',
        ])->assertSessionHasErrors('password');

        $this->assertSame('draft', $invoice->fresh()->state);

        $this->post(route('credit-notes.post', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('credit-notes.index'));

        $this->assertSame('posted', $invoice->fresh()->state);
    }

    public function test_credit_note_product_search_and_expense_note_persist_on_save(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN Persist Customer '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_credit_note' => true,
            'product_search_enabled' => false,
        ]);

        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'product_search_enabled' => '1',
            'expense_note' => 'Return freight',
            'lines' => [],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->product_search_enabled);
        $this->assertSame('RETURN FREIGHT', $invoice->expense_note);
    }

    public function test_cancel_credit_note_redirects_to_credit_note_tree(): void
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
            'is_credit_note' => true,
        ]);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('credit-notes.index'));

        $this->assertSame('cancelled', $invoice->fresh()->state);
    }

    public function test_supplier_return_credit_note_save_adds_qty_to_stock(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN Stock Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CN Stock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CN Stock Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CN Stock Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CN Stock Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CN Stock Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 1000,
            'batch' => 'CN-RET-1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'entry_stock_id' => $stock->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'batch' => 'CN-RET-1',
                    'qty' => 10,
                    'mrp' => 1000,
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                ],
            ],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $this->assertSame(10.0, (float) $stock->fresh()->stock);

        // Saving again with the same lines must not double-add.
        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'entry_stock_id' => $stock->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'batch' => 'CN-RET-1',
                    'qty' => 10,
                    'mrp' => 1000,
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                ],
            ],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $this->assertSame(10.0, (float) $stock->fresh()->stock);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('credit-notes.index'));

        $this->assertSame(10.0, (float) $stock->fresh()->stock);
        $this->assertSame('cancelled', $invoice->fresh()->state);
    }

    public function test_credit_note_medicine_line_without_stock_id_still_adds_qty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN Auto Stock Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CN Auto Stock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CN Auto Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CN Auto Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CN Auto Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CN Auto Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 8,
            'item_qty' => 8,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'CN-AUTO-1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'batch' => 'CN-AUTO-1',
                    'qty' => 3,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $this->assertSame(8.0, (float) $stock->fresh()->stock);
        $this->assertNotSame($stock->id, (int) $invoice->fresh('lines')->lines->first()->entry_stock_id);
    }

    public function test_credit_note_creates_new_stock_batch_when_none_exists(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CN No Stock Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CN No Stock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CN No Stock Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CN No Stock Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CN No Stock Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CN No Stock Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->from(route('credit-notes.edit', $invoice))
            ->put(route('credit-notes.update', $invoice), [
                'pharmacy_customer_id' => $customer->id,
                'gst_type' => 'minus',
                'payment_mode' => 'cash',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'expense' => 0,
                'lines' => [
                    [
                        'medicine_id' => $medicine->id,
                        'potency_id' => $potency->id,
                        'company_id' => $company->id,
                        'packing_id' => $packing->id,
                        'group_id' => $group->id,
                        'qty' => 2,
                        'mrp' => 50,
                        'discount_percent' => 0,
                        'tax_percent' => 5,
                    ],
                ],
            ])
            ->assertRedirect(route('credit-notes.edit', $invoice));

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line->entry_stock_id);
        $batch = EntryStock::query()->find($line->entry_stock_id);
        $this->assertNotNull($batch);
        $this->assertSame(2.0, (float) $batch->stock);
        $this->assertSame($medicine->id, (int) $batch->medicine_id);
    }
}
