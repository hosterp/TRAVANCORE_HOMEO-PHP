<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceCustomerFocusTest extends TestCase
{
    use DatabaseTransactions;

    private function staffUser(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }

    public function test_new_bill_page_asks_the_customer_field_to_take_focus(): void
    {
        $this->actingAs($this->staffUser());

        // create() always redirects to a freshly made draft, so the focus hint rides on the flash.
        $this->get(route('customer-invoices.create'))
            ->assertRedirect()
            ->assertSessionHas('fresh_bill', true);

        $page = $this->followingRedirects()->get(route('customer-invoices.create'));
        $page->assertOk();
        $page->assertSee('id="invoice-customer-search"', false);
        $page->assertSee('setupNewBillCustomerFocus', false);
        $page->assertSee("window.addEventListener('focus', focusCustomer)", false);
    }

    public function test_every_new_bill_type_puts_focus_on_customer(): void
    {
        $this->actingAs($this->staffUser());

        // Debit notes have a supplier header and no Customer field, so they are not listed.
        $createRoutes = [
            'customer-invoices.create',
            'b2b-invoices.create',
            'holding-invoices.create',
            'packing-slips.create',
            'credit-notes.create',
            'quotations.create',
        ];

        foreach ($createRoutes as $routeName) {
            $this->get(route($routeName))
                ->assertRedirect()
                ->assertSessionHas('fresh_bill', true);

            $page = $this->followingRedirects()->get(route($routeName));
            $page->assertOk();
            $page->assertSee('id="invoice-customer-search"', false);
            $page->assertSee('setupNewBillCustomerFocus', false);
        }
    }

    public function test_existing_bill_page_does_not_add_the_new_bill_focus_helper(): void
    {
        $this->actingAs($this->staffUser());

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $page = $this->get(route('customer-invoices.edit', $invoice));
        $page->assertOk();
        $page->assertDontSee('setupNewBillCustomerFocus', false);
    }
}
