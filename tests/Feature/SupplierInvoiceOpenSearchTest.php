<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplierInvoiceOpenSearchTest extends TestCase
{
    public function test_open_search_page_renders_filters(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 100,
            'total' => 105,
            'balance' => 105,
        ]);

        $response = $this->get(route('supplier-invoices.open-search', [
            'pharmacy_supplier_id' => $supplierId,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'from' => $invoice->id,
        ]));

        $response->assertOk();
        $response->assertSee('Open Search');
        $response->assertSee('Get Invoice Details');
        $response->assertSee('name="pharmacy_supplier_id"', false);
        $response->assertSee('name="date_from"', false);
        $response->assertSee('name="date_to"', false);
        // search=1 must be a hidden field so GET busy/disable handlers cannot drop it.
        $response->assertSee('name="search"', false);
        $response->assertSee('type="hidden"', false);
        $response->assertSee('Invoice Number');
        $response->assertSee('Choose filters and click Get Invoice Details.');
        $response->assertSee('Back');
        // Layout busy UX must not disable GET submitters (that strips named params like search=1).
        $response->assertSee("method === 'get'", false);
    }

    public function test_open_search_lists_matching_invoices(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');
        $match = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'subtotal' => 1000,
            'total' => 1050,
            'balance' => 1050,
        ]);

        $response = $this->get(route('supplier-invoices.open-search', [
            'pharmacy_supplier_id' => $supplierId,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'search' => 1,
        ]));

        $response->assertOk();
        $response->assertSee($match->displayNumber(), false);
        $response->assertSee(number_format((float) $match->fresh()->total, 2), false);
        $response->assertSee('View Invoice');
        $response->assertSee('wizard=1&readonly=1', false);
        $response->assertSee('js-open-bill-view', false);
        // View Invoice opens the invoice form in the wizard overlay, not a preview.
        $response->assertSee(route('supplier-invoices.edit', $match), false);
        $response->assertSee('si-bill-view-modal', false);
        $response->assertSee('si-bill-view-frame', false);
        $response->assertSee('Add All Invoice Line');
        $response->assertDontSee('Choose filters and click Get Invoice Details.');
    }

    public function test_open_search_invoice_wizard_preview_is_readonly(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Readonly Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', [
            'supplier_invoice' => $invoice,
            'wizard' => 1,
            'readonly' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('pharmacy-wizard', false);
        $response->assertSee('data-readonly="1"', false);
        $response->assertSee('This invoice is shown for reference only.');
        $response->assertDontSee('id="btn-save-invoice"', false);
    }

    public function test_bill_preview_shows_form_layout_for_paid_invoice_without_changing_state(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Preview Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'PAID-VIEW-1',
            'invoice_date' => now()->toDateString(),
            'state' => 'paid',
            'subtotal' => 100,
            'tax' => 5,
            'total' => 105,
            'balance' => 0,
            'remarks' => 'Paid bill preview',
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'batch' => 'PV-1',
            'received_qty' => 1,
            'qty' => 1,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'grand_total' => 105,
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('supplier-invoices.preview', $invoice));

        $response->assertOk();
        $response->assertSee('si-bill-preview', false);
        $response->assertSee('Invoice Date');
        $response->assertSee('Invoice No');
        $response->assertSee('Supplier');
        $response->assertSee('Company');
        $response->assertSee('Delivery Date');
        $response->assertSee('Total Box');
        $response->assertSee('Remarks');
        $response->assertSee('PAID-VIEW-1', false);
        $response->assertSee('Paid bill preview', false);
        $response->assertSee('odoo-status-paid', false);
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame(0.0, (float) $invoice->fresh()->balance);
    }

    public function test_open_search_add_all_links_back_to_draft(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');
        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $source = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 500,
        ]);

        $response = $this->get(route('supplier-invoices.open-search', [
            'pharmacy_supplier_id' => $supplierId,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'from' => $draft->id,
            'search' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('View Invoice');
        $response->assertSee('Add All Invoice Line');
        $response->assertSee('supplier-invoices/'.$draft->id.'/add-lines-from/'.$source->id, false);
    }

    public function test_add_all_invoice_line_persists_on_draft(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Add Lines Supplier '.uniqid()])->id;

        $group = PharmacyGroup::query()->create([
            'name' => 'Add Lines Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Add Lines Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Add Lines Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Add Lines Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Add Lines Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
        ]);

        $source = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 1050,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $source->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'SRC-1',
            'mrp' => 100,
            'received_qty' => 10,
            'qty' => 10,
            'u_price' => 100,
            'tax_percent' => 5,
            'grand_total' => 1050,
            'line_uid' => (string) Str::uuid(),
        ]);

        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->post(route('supplier-invoices.add-lines-from', [
            'supplier_invoice' => $draft,
            'source' => $source,
        ]))->assertRedirect(route('supplier-invoices.edit', $draft));

        $draft->refresh()->load('lines');
        $this->assertCount(1, $draft->lines);
        $this->assertSame($medicine->id, (int) $draft->lines->first()->medicine_id);
        $this->assertSame('SRC-1', $draft->lines->first()->batch);
        $this->assertSame($source->displayNumber(), $draft->previous_invoice);

        $edit = $this->get(route('supplier-invoices.edit', $draft));
        $edit->assertOk();
        $edit->assertSee($medicine->name);
        $edit->assertSee('SRC-1');
    }

    public function test_open_search_defaults_supplier_from_the_current_invoice_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Default Supplier '.uniqid()]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        // Arriving from the form without a supplier param must pre-select its supplier.
        $response = $this->get(route('supplier-invoices.open-search', ['from' => $invoice->id]));

        $response->assertOk();
        $response->assertSee('invoice-master-combobox', false);
        $response->assertSee('js-master-combobox-search', false);
        $response->assertSee('value="'.$supplier->name.'"', false);
        $response->assertSee('value="'.$supplier->id.'"', false);
    }

    public function test_form_open_search_link_carries_the_selected_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Link Supplier '.uniqid()]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));

        $response->assertOk();
        $response->assertSee('si-open-search-link', false);
        $response->assertSee('pharmacy_supplier_id='.$supplier->id, false);
    }

    public function test_add_all_invoice_line_copies_expiry_date(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Expiry Supplier '.uniqid()])->id;

        $source = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 105,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $source->id,
            'batch' => 'EXP-1',
            'mfd' => '01/2029',
            'exp' => '2029-12-31',
            'received_qty' => 5,
            'qty' => 5,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'grand_total' => 525,
            'line_uid' => (string) Str::uuid(),
        ]);

        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->post(route('supplier-invoices.add-lines-from', [
            'supplier_invoice' => $draft,
            'source' => $source,
        ]))->assertRedirect(route('supplier-invoices.edit', $draft))->assertSessionHasNoErrors();

        $draft->refresh()->load('lines');

        $this->assertCount(1, $draft->lines);
        $this->assertSame('EXP-1', $draft->lines->first()->batch);
        $this->assertSame('2029-12-31', $draft->lines->first()->exp->toDateString());
        $this->assertSame('01/2029', $draft->lines->first()->mfd);
    }
}
