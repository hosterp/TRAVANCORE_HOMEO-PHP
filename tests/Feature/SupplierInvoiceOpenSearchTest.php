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
        $response->assertSee('Invoice Number');
        $response->assertSee('Choose filters and click Get Invoice Details.');
        $response->assertSee('Back');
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
        $response->assertSee('Add All Invoice Line');
        $response->assertDontSee('Choose filters and click Get Invoice Details.');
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
}
