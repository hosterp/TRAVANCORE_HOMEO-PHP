<?php

namespace Tests\Feature;

use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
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
        $response->assertSee(route('reports.customer-payments.print'), false);
        $response->assertSee('name="html"', false);
        $response->assertSee('Cancel');
        $response->assertSee('SL No');
        $response->assertSee('Receipt No');
        $response->assertSee('Customer Name');
        $response->assertSee('Total Bill Amount');
        $response->assertSee('Paid Amount');
        $response->assertSee($payment->name);
        $response->assertSee($customer->name);
        $response->assertSee('350.5');
        $response->assertSee('customer-payment-report-page', false);

        $viewReport = $this->get(route('reports.customer-payments.print', [
            'from' => now()->format('d/m/Y'),
            'to' => now()->format('d/m/Y'),
            'pharmacy_customer_id' => $customer->id,
            'html' => 1,
        ]));
        $viewReport->assertOk();
        $viewReport->assertSee('Customer Payment Report');
        $viewReport->assertSee($payment->name);
        $viewReport->assertSee('class="cpr-detail"', false);
    }

    public function test_customer_payment_report_excludes_bounced_payments(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Report Admin']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CPR Bounced Cust '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $paid = PartnerPayment::query()->create([
            'name' => 'PAY/PAID-'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 420,
            'state' => 'paid',
            'validated_by' => $user->name,
        ]);

        $bounced = PartnerPayment::query()->create([
            'name' => 'PAY/BOUNCED-'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 999,
            'state' => 'bounced',
            'validated_by' => $user->name,
        ]);

        $filters = [
            'from' => now()->format('d/m/Y'),
            'to' => now()->format('d/m/Y'),
            'pharmacy_customer_id' => $customer->id,
            'html' => 1,
        ];

        $response = $this->get(route('reports.customer-payments', $filters));
        $response->assertOk();
        $response->assertSee($paid->name);
        $response->assertDontSee($bounced->name);

        $print = $this->get(route('reports.customer-payments.print', $filters));
        $print->assertOk();
        $print->assertSee($paid->name);
        $print->assertDontSee($bounced->name);
    }

    public function test_customer_payment_print_matches_odoo_column_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Report Admin']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'CPR Print Cust '.uniqid(),
            'place' => 'Kottayam',
            'is_credit_customer' => true,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'CPR Resp '.uniqid(),
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/PRINT-'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'upi',
            'received_amount' => 500,
            'state' => 'paid',
            'validated_by' => $user->name,
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'invoice_number' => 'INV/PRINT-1',
            'total' => 800,
            'balance_due' => 500,
            'amount_to_pay' => 500,
            'balance_after' => 300,
            'selected' => true,
        ]);

        $response = $this->get(route('reports.customer-payments.print', [
            'from' => now()->format('d/m/Y'),
            'to' => now()->format('d/m/Y'),
            'pharmacy_customer_id' => $customer->id,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Customer Payment Report');
        $response->assertSee(' To Today', false);
        $response->assertSee('SL No');
        $response->assertSee('Receipt No');
        $response->assertSee('Customer Name');
        $response->assertSee('Responsible Person');
        $response->assertSee('Bill Number');
        $response->assertSee('Credit');
        $response->assertSee('Cash');
        $response->assertSee('Advance');
        $response->assertSee('UPI');
        $response->assertSee('Cheque');
        $response->assertSee('Card');
        $response->assertSee('Total Bill Amount');
        $response->assertSee('Paid Amount');
        $response->assertSee('size: A4 landscape', false);
        $response->assertSee('table-layout: fixed', false);
        $response->assertSee('Full Screen');
        $response->assertSee('id="cpr-fullscreen-btn"', false);
        $response->assertSee('id="cpr-report-shell"', false);
        $response->assertSee('cpr-table-wrap', false);
        $response->assertSee('colspan="7"', false);
        $response->assertSee('total-label', false);
        $response->assertSee($payment->name);
        $response->assertSee($customer->name);
        $response->assertSee($responsible->name);
        $response->assertSee('INV/PRINT-1');
        $response->assertSee('>500.0<', false);
        $response->assertSee('>800.0<', false);
        $response->assertSee('>Total<', false);
        $response->assertSee('class="cpr-detail"', false);
    }
}
