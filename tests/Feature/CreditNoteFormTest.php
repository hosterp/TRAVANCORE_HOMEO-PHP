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
            ->assertSee($invoice->invoice_number)
            ->assertSee('Draft')
            ->assertSee('Posted')
            ->assertSee('Cancelled')
            ->assertSee('Customer')
            ->assertSee('— Select customer —', false)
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
            ->assertSee('Type to filter…')
            ->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false)
            ->assertSee('Select Hold Bill')
            ->assertSee('id="select-hold-bill-search"', false)
            ->assertSee('Search Stock (F3)')
            ->assertSee('js-open-stock-wizard', false)
            ->assertSee('Open Search')
            ->assertSee('customer-invoices/open-search', false)
            ->assertSee('Save As Hold Bill')
            ->assertSee('name="open_hold"', false)
            ->assertSee('Post (F12)')
            ->assertSee('js-open-credit-post-wizard', false)
            ->assertSee('credit-post-password-wizard', false)
            ->assertDontSee('formaction="'.route('credit-notes.post', $invoice).'"', false)
            ->assertSee('delete-selected-line', false)
            ->assertSee('findLineRowToDelete', false)
            ->assertSee('name="expense_note"', false)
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
            ->assertSee('summary-balance', false);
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
        $this->assertSame(1142.86, (float) $recalculated->subtotal);
        $this->assertSame(57.14, (float) $recalculated->tax_total);
        $this->assertSame(1200.0, (float) $recalculated->total);
        $this->assertSame(1200.0, (float) $recalculated->balance);
    }

    public function test_credit_note_save_persists_supplier_return_lines_and_totals(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'CN Return Supplier '.uniqid(),
        ]);
        $sourceInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 1200,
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

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_credit_note' => true,
        ]);

        $this->put(route('credit-notes.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'source_supplier_invoice_id' => $sourceInvoice->id,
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
                    'qty' => 12,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('credit-notes.edit', $invoice));

        $invoice->refresh()->load(['lines', 'supplier', 'sourceSupplierInvoice']);
        $this->assertSame($supplier->id, (int) $invoice->pharmacy_supplier_id);
        $this->assertSame($sourceInvoice->id, (int) $invoice->source_supplier_invoice_id);
        $this->assertNull($invoice->pharmacy_customer_id);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame(1200.0, (float) $invoice->total);
        $this->assertSame(1142.86, (float) $invoice->subtotal);
        $this->assertSame(57.14, (float) $invoice->tax_total);
        $this->assertSame(1200.0, (float) $invoice->balance);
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

        $supplier = PharmacySupplier::query()->create([
            'name' => 'CN Persist Supplier '.uniqid(),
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
}
