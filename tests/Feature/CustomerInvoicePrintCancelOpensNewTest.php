<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoicePrintCancelOpensNewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_print_cancel_is_plain_link_to_create_new_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create(['name' => 'Print Cancel Customer '.uniqid()]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RPC-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 100,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
        ]);

        $createPath = route('customer-invoices.create', absolute: false);

        $print = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $print->assertOk();
        $print->assertHeader('Cache-Control');
        $print->assertSee('id="print-cancel-btn"', false);
        $print->assertSee('href="'.$createPath.'"', false);
        $print->assertSee('data-cancel-action="new-invoice"', false);
        $print->assertSee('afterprint', false);
        $print->assertSee('closeHtmlAfterPreview', false);
        $print->assertSee('pharmacy-print-close', false);
        $print->assertSee('location.replace(newInvoiceUrl)', false);

        $follow = $this->actingAs($user)->get($createPath);
        $follow->assertRedirect();
        $location = $follow->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertMatchesRegularExpression('#/customer-invoices/\d+/edit$#', parse_url($location, PHP_URL_PATH) ?? '');
    }

    public function test_pay_returns_to_paid_invoice_with_print_overlay_flash(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 50,
            'balance' => 50,
            'subtotal' => 50,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
        ]);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 50,
            'payment_mode' => 'cash',
            'cash_given' => 50,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])
            ->assertRedirect(route('customer-invoices.edit', $invoice))
            ->assertSessionHas('print_after_pay_id', $invoice->id);
    }
}
