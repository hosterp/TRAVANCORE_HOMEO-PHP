<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Tests\TestCase;

class PackingSlipUiTest extends TestCase
{
    public function test_packing_slip_form_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->followingRedirects()->get(route('packing-slips.create'));
        $response->assertOk();
        $response->assertSee('PACKING SLIP');
        $response->assertDontSee('CASH/CREDIT TAX INVOICE');
        $response->assertDontSee('>PK/</span>', false);
        $response->assertDontSee('>NEW</span>', false);
        $this->assertMatchesRegularExpression('/\d{4}\/\d{4}-\d{2}/', $response->getContent());
        $response->assertSee('Draft');
        $response->assertSee('Open');
        $response->assertSee('Save As Hold Bill');
        $response->assertSee('Print Invoice(F10)');
        $response->assertSee('Cancel Invoice');
        $response->assertSee('Search Stock (F3)');
        $response->assertSee('id="packing-slip-picker"', false);
        $response->assertSee('id="packing-customer-invoice-picker"', false);
        $response->assertSee('data-caption="Select Packing Slip"', false);
        $response->assertSee('data-caption="Select Customer Invoice"', false);
        $response->assertDontSee('id="select-packing-slip-search"', false);
        $response->assertDontSee('id="select-customer-invoice-search"', false);
        $response->assertSee('Add a line');
        $response->assertSee('>Product</th>', false);
        $response->assertSee('>Potency</th>', false);
        $response->assertSee('>Rack</th>', false);
        $response->assertDontSee('Expiry Medicine');
        $response->assertDontSee('data-customer-type="credit"', false);
        $response->assertDontSee('invoice-customer-type-filter', false);
        $response->assertSee(route('masters.doctors.quick-store'), false);
    }

    public function test_packing_slip_create_opens_edit_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $before = CustomerInvoice::query()->where('is_packing_invoice', true)->count();

        $response = $this->get(route('packing-slips.create'));
        $invoice = CustomerInvoice::query()
            ->where('is_packing_invoice', true)
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($invoice);
        $this->assertSame($before + 1, CustomerInvoice::query()->where('is_packing_invoice', true)->count());
        $response->assertRedirect(route('packing-slips.edit', $invoice));
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $invoice->invoice_number);
        $this->assertSame($invoice->invoice_number, $invoice->displayNumber());
        $this->assertSame($invoice->invoice_number, $invoice->sequence_name);
    }

    public function test_packing_slip_numbers_increment_within_financial_year(): void
    {
        $fy = CustomerInvoice::financialYearLabel(now()->toDateString());
        $first = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);
        $second = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        $this->assertSame($fy, substr((string) $first->fresh()->invoice_number, -strlen($fy)));
        $this->assertSame($fy, substr((string) $second->fresh()->invoice_number, -strlen($fy)));

        $firstSeq = (int) strtok((string) $first->fresh()->invoice_number, '/');
        $secondSeq = (int) strtok((string) $second->fresh()->invoice_number, '/');
        $this->assertSame($firstSeq + 1, $secondSeq);
    }
}
