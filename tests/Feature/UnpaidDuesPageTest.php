<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UnpaidDuesPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unpaid_dues_lists_posted_credit_invoices_with_balance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Unpaid Dues Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 50000,
            'credit_limit_amount' => 50000,
            'credit_remaining_amount' => 50000,
        ]);

        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Responsible '.uniqid(),
        ]);

        $unpaid = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'UD-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 1250,
            'balance' => 1250,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $nullStateUnpaid = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'UDN-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 800,
            'balance' => 800,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => null,
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'UDP-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'posted',
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'UDD-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 300,
            'balance' => 300,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'payment_state' => 'not_paid',
            'status' => 'draft',
            'is_credit_customer' => true,
        ]);

        $response = $this->get(route('unpaid-dues.index'));

        $response->assertOk();
        $response->assertSee('Unpaid Dues');
        $response->assertSee($unpaid->invoice_number);
        $response->assertSee($nullStateUnpaid->invoice_number);
        $response->assertSee('₹ 1,250.00');
        $response->assertDontSee('No unpaid dues.');
    }

    public function test_unpaid_dues_excludes_paid_posted_invoices(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Paid Only Customer '.uniqid(),
        ]);

        $paidNumber = 'PAID-'.uniqid();

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => $paidNumber,
            'invoice_date' => now()->toDateString(),
            'total' => 1500,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'posted',
        ]);

        $response = $this->get(route('unpaid-dues.index'));

        $response->assertOk();
        $response->assertDontSee($paidNumber);
    }
}
