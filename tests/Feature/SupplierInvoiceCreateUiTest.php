<?php

namespace Tests\Feature;

use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceCreateUiTest extends TestCase
{
    public function test_new_supplier_invoice_shows_odoo_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->followingRedirects()->get(route('supplier-invoices.create'));
        $response->assertOk();
        $response->assertSee('SUPPLIER INVOICE');
        $this->assertMatchesRegularExpression('/\d{4}\/\d{4}-\d{2}/', $response->getContent());
        $response->assertDontSee('>NEW</span>', false);
        $response->assertSee('si-odoo-header', false);
        $response->assertSee('#f3e8ff', false);
        $response->assertSee('#7c3aed', false);
        $response->assertSee('name="pharmacy_supplier_id"', false);
        $response->assertSee('id="invoice-supplier"', false);
        $response->assertSee('autofocus', false);
        $response->assertSee('Supplier *');
        $response->assertSee('id="invoice-supplier" autofocus required', false);
        $response->assertSee('isRequiredEmpty', false);
        $response->assertSee('invoice-address', false);
        $response->assertSee('e.shiftKey', false);
        $response->assertSee("target.id === 'delivery-date'", false);
        $response->assertSee('js-line-medicine', false);
        $response->assertSee('js-line-disc', false);
        $response->assertSee('js-line-rack', false);
        $response->assertSee('focusNextLineProduct', false);
        $response->assertSee('moveBackFromLineField', false);
        $response->assertSee('ArrowLeft', false);
        $response->assertSee('recalcInvoice', false);
        $response->assertSee('Invoice No');
        $response->assertSee('PO Number');
        $response->assertSee('name="po_number"', false);
        $response->assertSee('Address');
        $response->assertSee('name="address"', false);
        $response->assertSee('<textarea id="invoice-address"', false);
        $response->assertSee('Inv Date');
        $response->assertSee('Inv Amount');
        $response->assertSee('id="invoice-amount"', false);
        $response->assertSee('name="invoice_amount"', false);
        $response->assertSee('Previous Inv');
        $response->assertSee('name="previous_invoice"', false);
        $response->assertSee('id="previous-invoice"', false);
        $response->assertSee('Select previous bill');
        $response->assertSee('loadPreviousInvoiceLines', false);
        $response->assertSee('previous-options', false);
        $response->assertSee('copy-lines', false);
        $response->assertSee('Delivery Date');
        $response->assertSee('Invoice Lines');
        $response->assertSee('>Product *</th>', false);
        $response->assertSee('>Potency *</th>', false);
        $response->assertSee('>Company *</th>', false);
        $response->assertSee('>Batch</th>', false);
        $response->assertSee('>Pack *</th>', false);
        $response->assertSee('>Group *</th>', false);
        $response->assertSee('>Mfd</th>', false);
        $response->assertSee('>Exp</th>', false);
        $response->assertSee('>Ord</th>', false);
        $response->assertSee('>Rec *</th>', false);
        $response->assertSee('js-line-required', false);
        $response->assertSee('validateRequiredLineFields', false);
        $response->assertSee('>Free</th>', false);
        $response->assertSee('>Dis%</th>', false);
        $response->assertSee('>U Price</th>', false);
        $response->assertSee('name="lines[0][ordered_qty]"', false);
        $response->assertSee('name="lines[0][received_qty]"', false);
        $response->assertSee('name="lines[0][free_qty]"', false);
        $response->assertSee('applyFreeQtyToReceived', false);
        $response->assertSee('data-prev-free', false);
        $response->assertSee('name="lines[4][medicine_id]"', false);
        $response->assertSee('Bill Discount');
        $response->assertSee('Validated By');
        $response->assertSee('name="validated_by"', false);
        $response->assertSee('Open Search');
        $response->assertSee('supplier-invoices/open-search', false);
        $response->assertDontSee('stock/search', false);
        $response->assertSee('Discount Total');
        $response->assertSee('id="summary-subtotal"', false);
        $response->assertSee('id="summary-total"', false);
        $response->assertSee('Balance');
        $response->assertSee('Load Invoice Line');
        $response->assertSee('Add a line');
        $response->assertSee('Discard');
        $response->assertSee('id="discard-form"', false);
        $response->assertSee('Draft');
        $response->assertSee('Posted');
        $response->assertSee('Cancelled');
    }

    public function test_discard_deletes_draft_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->post(route('supplier-invoices.discard', $invoice));

        $response->assertRedirect(route('supplier-invoices.index'));
        $this->assertDatabaseMissing('supplier_invoices', ['id' => $invoice->id]);
    }

    public function test_discard_reuses_invoice_number_in_series(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $first = $this->get(route('supplier-invoices.create'));
        $draft = SupplierInvoice::query()->latest('id')->first();
        $this->assertNotNull($draft);
        $discardedNumber = $draft->pharmacy_inv_no;
        $first->assertRedirect(route('supplier-invoices.edit', $draft));

        $this->post(route('supplier-invoices.discard', $draft))
            ->assertRedirect(route('supplier-invoices.index'));

        $second = $this->get(route('supplier-invoices.create'));
        $reused = SupplierInvoice::query()->latest('id')->first();

        $this->assertNotNull($reused);
        $this->assertSame($discardedNumber, $reused->pharmacy_inv_no);
        $second->assertRedirect(route('supplier-invoices.edit', $reused));
    }

    public function test_create_generates_invoice_number_immediately(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('supplier-invoices.create'));
        $invoice = SupplierInvoice::query()->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertNotEmpty($invoice->pharmacy_inv_no);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', $invoice->pharmacy_inv_no);
        $response->assertRedirect(route('supplier-invoices.edit', $invoice));

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($invoice->pharmacy_inv_no)
            ->assertDontSee('>NEW</span>', false);
    }

    public function test_store_requires_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'invoice_date' => now()->toDateString(),
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['pharmacy_supplier_id' => 'Supplier is required.']);
    }
}
