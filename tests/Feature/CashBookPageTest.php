<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CashBookPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payments_menu_includes_cash_book_and_page_matches_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Cash Admin']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cash Book Partner '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'total' => 200,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'paid',
            'billed_by' => $user->id,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Cash Book');
        $home->assertSee(route('reports.cashbook'), false);

        $response = $this->get(route('reports.cashbook', [
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
            'payment_mode' => 'cash',
        ]));

        $response->assertOk();
        $response->assertSee('Cashbook');
        $response->assertSee('Date From');
        $response->assertSee('Date To');
        $response->assertSee('Payment Mode');
        $response->assertSee('View Collection');
        $response->assertSee('Print');
        $response->assertSee(route('reports.cashbook.print'), false);
        $response->assertSee('Invoice');
        $response->assertSee('Partner');
        $response->assertSee('Credited');
        $response->assertSee($invoice->fresh()->invoice_number);
        $response->assertSee($customer->name);
        $response->assertSee('200.00');
        $response->assertSee('cashbook-page', false);
        $response->assertSee('payment-tree-page', false);
        $response->assertSee('cashbook-field', false);
        $response->assertSee('Total :');
    }

    public function test_cashbook_collection_print_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Cash Admin']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cash Print Partner '.uniqid(),
            'place' => 'Kottayam',
            'is_credit_customer' => false,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => '0006/2026-27',
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'paid',
            'billed_by' => $user->id,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $response = $this->get(route('reports.cashbook.print', [
            'from' => now()->format('d/m/Y'),
            'to' => now()->format('d/m/Y'),
            'payment_mode' => 'cash',
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('TRAVANCORE HOMEO MEDICALS');
        $response->assertSee('TC 25/1613(1) SS KOVIL ROAD THAMPANOOR');
        $response->assertSee('GSTIN');
        $response->assertSee('Cashbook Collection');
        $response->assertSee('Date From:');
        $response->assertSee('Date To:');
        $response->assertSee('Payment Mode: Cash');
        $response->assertSee('Invoice');
        $response->assertSee('Partner');
        $response->assertSee('Payment Mode');
        $response->assertSee('User');
        $response->assertSee('Credited');
        $response->assertSee('cashbook-detail', false);
        $response->assertSee('#1a4d6e', false);
        $response->assertSee($invoice->invoice_number);
        $response->assertSee($customer->name);
        $response->assertSee('₹ 500.00');
        $response->assertSee('>Total<', false);
    }
}
