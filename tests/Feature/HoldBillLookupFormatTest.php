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

        $expectedLabel = $hold->displayNumber().' - '.$customer->name.' - 2026-11-13';

        $this->get(route('customer-invoices.edit', $draft))
            ->assertOk()
            ->assertSee('id="hold-bill-picker-list"', false)
            ->assertSee('data-url="'.url('/holding-invoices/'.$hold->id.'/edit').'"', false)
            ->assertSee('data-number="'.$hold->displayNumber().'"', false)
            ->assertSee('data-label="'.$expectedLabel.'"', false)
            ->assertSee('>'.$expectedLabel.'</li>', false);
    }

    public function test_bill_picker_keeps_hold_bills_and_customer_invoices_in_separate_lists(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Merged Picker Customer '.uniqid(),
        ]);

        $hold = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-13',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'invoice_number' => '0091/2026-27',
            'total' => 100,
            'balance' => 100,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => '2026-11-14',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'paid',
            'status' => 'paid',
            'is_holding_invoice' => false,
            'invoice_number' => '0092/2026-27',
            'total' => 50,
            'balance' => 0,
        ]);

        $draft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
        ]);

        $response = $this->get(route('customer-invoices.edit', $draft));
        $response->assertOk();

        // Both dropdowns exist, each with its own list.
        $this->assertSame(1, substr_count($response->getContent(), 'id="hold-bill-picker-list"'));
        $this->assertSame(1, substr_count($response->getContent(), 'id="customer-invoice-picker-list"'));

        // The model assigns its own invoice number on save, so build the label from it.
        $savedNumber = $invoice->fresh()->displayNumber();

        $holdListHtml = $this->listHtml($response->getContent(), 'hold-bill-picker-list');
        $invoiceListHtml = $this->listHtml($response->getContent(), 'customer-invoice-picker-list');

        $this->assertStringContainsString('data-number="'.$hold->displayNumber().'"', $holdListHtml);
        $this->assertStringNotContainsString($savedNumber, $holdListHtml);

        $this->assertStringContainsString(
            'data-label="'.$savedNumber.' - '.$customer->name.' - 2026-11-14"',
            $invoiceListHtml
        );
    }

    private function listHtml(string $html, string $listId): string
    {
        $start = strpos($html, 'id="'.$listId.'"');
        $this->assertNotFalse($start, $listId.' not rendered');

        $end = strpos($html, '</ul>', $start);

        return substr($html, $start, $end - $start);
    }
}
