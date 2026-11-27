<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HoldBillLookupFormatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hold_bill_dropdown_lists_number_name_and_date(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold List Customer '.uniqid(),
        ]);

        $hold = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-13',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'invoice_number' => '0012/2026-27',
            'sequence_name' => '0012/2026-27',
            'total' => 100,
            'balance' => 100,
        ]);

        $draft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
        ]);

        $expectedLabel = $hold->displayNumber().' - '.$customer->name.' - 13/11/2026';

        $this->get(route('customer-invoices.edit', $draft))
            ->assertOk()
            ->assertSee('id="hold-bill-options"', false)
            ->assertSee('data-id="'.$hold->id.'"', false)
            ->assertSee('data-number="'.$hold->displayNumber().'"', false)
            ->assertSee('value="'.$expectedLabel.'"', false)
            ->assertSee('data-format="number-name-date"', false);
    }
}
