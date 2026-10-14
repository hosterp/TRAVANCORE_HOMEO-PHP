<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PostedInvoiceEditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_posted_invoice_show_page_exposes_edit_and_opens_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Posted Edit Customer '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'total' => 1500,
            'balance' => 0,
        ]);

        $show = $this->get(route('customer-invoices.show', $invoice));
        $show->assertOk();
        $show->assertSee('Edit');
        $show->assertSee(route('customer-invoices.edit', $invoice), false);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('Invoice Form');
        $edit->assertSee('id="btn-save-invoice"', false);
        $edit->assertSee('Posted');
    }

    public function test_posted_invoice_can_be_saved_from_edit_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Posted Save Customer '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'total' => 1500,
            'balance' => 0,
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'upi',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'lines' => [],
        ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $this->assertSame('upi', $invoice->fresh()->payment_mode);
        $this->assertSame('posted', $invoice->fresh()->state);
    }
}
