<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Tests\TestCase;

class CustomerInvoiceNumberTest extends TestCase
{
    public function test_regular_invoice_number_uses_r0000_format(): void
    {
        $this->assertSame('R0034', CustomerInvoice::formatRegularNumber(34));
        $this->assertSame('R0001', CustomerInvoice::formatRegularNumber(1));
        $this->assertSame('R0125', CustomerInvoice::formatRegularNumber(125));
    }

    public function test_creating_customer_invoice_assigns_r_number(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $expected = CustomerInvoice::formatRegularNumber((int) $invoice->id);

        $this->assertSame($expected, $invoice->fresh()->invoice_number);
        $this->assertSame($expected, $invoice->fresh()->displayNumber());
        $this->assertMatchesRegularExpression('/^R\d{4,}$/', $invoice->fresh()->invoice_number);
    }

    public function test_new_bill_create_generates_invoice_number_immediately(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('customer-invoices.create'));
        $invoice = $this->invoiceFromCreateRedirect($response);

        $expected = CustomerInvoice::formatRegularNumber((int) $invoice->id);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $this->assertSame($expected, $invoice->invoice_number);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($expected)
            ->assertDontSee('>NEW</span>', false);
    }

    public function test_new_bill_always_creates_next_invoice_not_old_empty_draft(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $oldEmpty = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 0,
            'billed_by' => $user->id,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $beforeMaxId = (int) CustomerInvoice::query()->max('id');

        $response = $this->get(route('customer-invoices.create'));
        $invoice = $this->invoiceFromCreateRedirect($response);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $this->assertNotSame((int) $oldEmpty->id, (int) $invoice->id);
        $this->assertGreaterThan($beforeMaxId, (int) $invoice->id);
        $this->assertSame(
            CustomerInvoice::formatRegularNumber((int) $invoice->id),
            $invoice->invoice_number
        );
    }

    protected function invoiceFromCreateRedirect($response): CustomerInvoice
    {
        $location = (string) $response->headers->get('Location');
        $this->assertMatchesRegularExpression('#/customer-invoices/(\d+)/edit#', $location);
        preg_match('#/customer-invoices/(\d+)/edit#', $location, $matches);

        return CustomerInvoice::query()->findOrFail((int) $matches[1]);
    }
}
