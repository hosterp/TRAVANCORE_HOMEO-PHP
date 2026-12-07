<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceOpenSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_open_search_lists_customer_invoices_and_copies_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Open Search Customer '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Open Search Med '.uniqid(),
            'can_be_sold' => true,
        ]);

        $source = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'total' => 50,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $source->id,
            'medicine_id' => $medicine->id,
            'batch' => 'OS1',
            'qty' => 2,
            'mrp' => 25,
            'unit_p' => 25,
            'unit_tp' => 25,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 50,
            'discount_percent' => 0,
        ]);

        $draft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $list = $this->get(route('customer-invoices.open-search', [
            'from' => $draft->id,
            'pharmacy_customer_id' => $customer->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'search' => 1,
        ]));
        $list->assertOk();
        $list->assertSee('Open Search');
        $list->assertSee('name="search"', false);
        $list->assertSee($source->displayNumber(), false);
        $list->assertSee('readonly=1', false);
        $list->assertSee('Add All Invoice Line');

        // Filters alone (no search flag) must not list invoices — matches the button gate.
        $gated = $this->get(route('customer-invoices.open-search', [
            'from' => $draft->id,
            'pharmacy_customer_id' => $customer->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));
        $gated->assertOk();
        $gated->assertSee('Choose filters and click Get Invoice Details.');
        $gated->assertDontSee($source->displayNumber(), false);

        $copy = $this->post(route('customer-invoices.add-lines-from', [
            'customer_invoice' => $draft,
            'source' => $source,
        ]));
        $copy->assertRedirect(route('customer-invoices.edit', $draft));

        $this->assertSame(1, $draft->fresh()->lines()->count());
        $this->assertSame($medicine->id, (int) $draft->fresh()->lines()->first()->medicine_id);
    }

    public function test_open_search_invoice_preview_is_readonly(): void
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

        $response = $this->get(route('customer-invoices.edit', [
            'customer_invoice' => $invoice,
            'readonly' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('is-paid-readonly', false);
        $response->assertSee('data-paid-readonly="1"', false);
        $response->assertDontSee('id="btn-save-invoice"', false);
    }
}
