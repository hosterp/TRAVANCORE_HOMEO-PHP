<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Tests\TestCase;

class InvoiceMenuNavTest extends TestCase
{
    public function test_invoices_menu_lists_odoo_submenu_items(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Invoices ▾', false);
        $home->assertSee('Customer Invoices');
        $home->assertSee('Holding Invoices');
        $home->assertSee('B2B Tax Invoices');
        $home->assertSee('Packing Slip');
        $home->assertSee('Credit Note');
        $home->assertSee('Debit Note');
        $home->assertSee('Quotation');
        $home->assertSee('Cash/Credit Timer Logs');
        $home->assertSee('Employee Performance');
        $home->assertSee('invoices/b2b', false);
        $home->assertSee('invoices/credit-notes', false);
        $home->assertSee('invoices/debit-notes', false);
        $home->assertSee('invoices/timer-logs', false);
        $home->assertSee('employee-performance', false);
    }

    public function test_new_invoice_menu_pages_load(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('invoices.b2b.index'))
            ->assertOk()
            ->assertSee('B2B Tax Invoices');

        $this->followingRedirects()
            ->get(route('invoices.credit-notes.index'))
            ->assertOk()
            ->assertSee('Credit Note');

        $this->followingRedirects()
            ->get(route('invoices.debit-notes.index'))
            ->assertOk()
            ->assertSee('Debit Note')
            ->assertSee('New Debit Note');

        $this->get(route('invoices.timer-logs.index'))
            ->assertOk()
            ->assertSee('Cash/Credit Timer Logs');

        $this->get(route('employee-performance.index'))
            ->assertOk()
            ->assertSee('Employee Performance');
    }

    public function test_b2b_menu_lists_bills_for_b2b_customers(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $b2bCustomer = PharmacyCustomer::query()->create([
            'name' => 'B2B Menu Customer '.uniqid(),
            'is_b2b' => true,
        ]);
        $regularCustomer = PharmacyCustomer::query()->create([
            'name' => 'Regular Menu Customer '.uniqid(),
            'is_b2b' => false,
        ]);

        $b2bBill = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $b2bCustomer->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'total' => 500,
        ]);
        $regularBill = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $regularCustomer->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'total' => 200,
        ]);

        $b2bList = $this->followingRedirects()->get(route('invoices.b2b.index'));
        $b2bList->assertOk();
        $b2bList->assertSee('B2B Tax Invoices');
        $b2bList->assertSee($b2bCustomer->name);
        $b2bList->assertDontSee($regularCustomer->name);

        $customerList = $this->get(route('customer-invoices.index'));
        $customerList->assertOk();
        $customerList->assertSee($regularCustomer->name);
        $customerList->assertDontSee($b2bCustomer->name);

        $this->get(route('b2b-invoices.edit', $b2bBill))
            ->assertOk();
    }
}
