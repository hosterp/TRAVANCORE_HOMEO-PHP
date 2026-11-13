<?php

namespace Tests\Feature;

use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerPaymentReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payments_menu_includes_customer_payment_report_and_filters_work(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Report Admin']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CPR Partner '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/0250',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 350.50,
            'state' => 'paid',
            'validated_by' => $user->name,
        ]);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Customer Payment Report');
        $home->assertSee(route('reports.customer-payments'), false);

        $response = $this->get(route('reports.customer-payments', [
            'from' => now()->format('d/m/Y'),
            'to' => now()->format('d/m/Y'),
            'pharmacy_customer_id' => $customer->id,
            'receipt_number' => 'PAY/0250',
            'user_id' => $user->id,
            'view' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Customer Payment Report');
        $response->assertSee('DD/MM/YYYY', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertDontSee('<select id="cpr_customer"', false);
        $response->assertSee('Date From');
        $response->assertSee('Date To');
        $response->assertSee('Customer Name');
        $response->assertSee('Receipt Number');
        $response->assertSee('E.G. PAY/0250', false);
        $response->assertSee('View');
        $response->assertSee('Print');
        $response->assertSee('Cancel');
        $response->assertSee('Receipt No');
        $response->assertSee($payment->name);
        $response->assertSee($customer->name);
        $response->assertSee('350.50');
        $response->assertSee('customer-payment-report-page', false);
    }
}
