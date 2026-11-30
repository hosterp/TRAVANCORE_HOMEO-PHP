<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyHomeCard;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Pharmacy\DashboardCardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NetAmountReportUiTest extends TestCase
{
    use DatabaseTransactions;

    private function signIn(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    private function makeCustomerInvoice(array $attributes = []): CustomerInvoice
    {
        return CustomerInvoice::query()->create($attributes + [
            'invoice_number' => 'NA-C-'.uniqid(),
            'invoice_date' => Carbon::yesterday()->toDateString(),
            'total' => 100,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
    }

    private function makeSupplierInvoice(array $attributes = []): SupplierInvoice
    {
        $supplierId = $attributes['pharmacy_supplier_id'] ?? PharmacySupplier::query()->create([
            'name' => 'NA Supplier '.uniqid(),
        ])->id;

        return SupplierInvoice::query()->create($attributes + [
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'NA-S-'.uniqid(),
            'invoice_date' => Carbon::yesterday()->toDateString(),
            'state' => 'posted',
            'total' => 100,
            'balance' => 100,
            'subtotal' => 100,
        ]);
    }

    public function test_dashboard_net_amount_card_links_to_sale_report(): void
    {
        $this->signIn();

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'Net Amount (Yesterday)', 'sequence' => 1]);

        $cards = collect(app(DashboardCardService::class)->getCards())->keyBy('name');
        $this->assertSame(
            route('reports.net-amount'),
            $cards['Net Amount (Yesterday)']['detail_route'],
        );

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee(route('reports.net-amount'), false);
    }

    public function test_sale_report_shows_you_gave_and_you_got_cards(): void
    {
        $this->signIn();
        $yesterday = Carbon::yesterday()->toDateString();

        $this->makeSupplierInvoice([
            'invoice_date' => $yesterday,
            'total' => 450,
            'balance' => 450,
            'state' => 'posted',
        ]);
        $this->makeCustomerInvoice([
            'invoice_date' => $yesterday,
            'total' => 1220,
            'balance' => 1220,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
        ]);

        $breakdown = app(DashboardCardService::class)->netAmountYesterdayBreakdown($yesterday);

        $response = $this->get(route('reports.net-amount', ['date' => $yesterday]));
        $response->assertOk();
        $response->assertSee('Sale Report');
        $response->assertSee('You Gave (Not Paid)');
        $response->assertSee('You Got (Pending)');
        $response->assertSee('₹ '.number_format($breakdown['you_gave'], 2), false);
        $response->assertSee('₹ '.number_format($breakdown['you_got'], 2), false);
        $response->assertSee(route('reports.net-amount.details', ['bucket' => 'you_gave', 'date' => $yesterday]), false);
        $response->assertSee(route('reports.net-amount.details', ['bucket' => 'you_got', 'date' => $yesterday]), false);
        $response->assertSee(route('pharmacy.home'), false);
        $response->assertDontSee(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-gave']), false);
        $response->assertDontSee(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-got']), false);
        $response->assertDontSee('tree-export-actions', false);
    }

    public function test_net_amount_detail_tree_has_excel_and_print(): void
    {
        $this->signIn();
        $yesterday = Carbon::yesterday()->toDateString();

        $gave = $this->get(route('reports.net-amount.details', [
            'bucket' => 'you_gave',
            'date' => $yesterday,
        ]));
        $gave->assertOk();
        $gave->assertSee(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-gave']), false);
        $gave->assertSee(route('pharmacy.home.card.pdf', ['card' => 'net-amount-you-gave', 'print' => 1]), false);

        $got = $this->get(route('reports.net-amount.details', [
            'bucket' => 'you_got',
            'date' => $yesterday,
        ]));
        $got->assertOk();
        $got->assertSee(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-got']), false);
        $got->assertSee(route('pharmacy.home.card.pdf', ['card' => 'net-amount-you-got', 'print' => 1]), false);
    }

    public function test_net_amount_bucket_excel_exports(): void
    {
        $this->signIn();
        $yesterday = Carbon::yesterday()->toDateString();

        $supplierBill = $this->makeSupplierInvoice([
            'supplier_invoice_no' => 'NA-XLS-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 500,
            'balance' => 500,
            'state' => 'posted',
        ]);
        $pendingCustomer = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-XLC-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 1220,
            'balance' => 1220,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
        ]);

        $gaveExcel = $this->get(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-gave']));
        $gaveExcel->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'na_gave_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $gaveExcel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);
        $this->assertIsString($sheet);
        $this->assertStringContainsString('You Gave (Not Paid)', $sheet);
        $this->assertStringContainsString($supplierBill->displayNumber(), $sheet);

        $gotExcel = $this->get(route('pharmacy.home.card.excel', ['card' => 'net-amount-you-got']));
        $gotExcel->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'na_got_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $gotExcel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);
        $this->assertIsString($sheet);
        $this->assertStringContainsString('You Got (Pending)', $sheet);
        $this->assertStringContainsString($pendingCustomer->invoice_number, $sheet);
    }

    public function test_you_gave_lists_supplier_bills_and_you_got_lists_pending_customer_payments(): void
    {
        $this->signIn();
        $yesterday = Carbon::yesterday()->toDateString();

        $supplierBill = $this->makeSupplierInvoice([
            'supplier_invoice_no' => 'NA-SUP-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 500,
            'balance' => 500,
            'state' => 'posted',
        ]);
        $pendingCustomer = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-DUE-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 1220,
            'balance' => 1220,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
        ]);
        $paidCustomer = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-PAID-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 340,
            'balance' => 0,
            'payment_state' => 'paid',
        ]);

        $gave = $this->get(route('reports.net-amount.details', [
            'bucket' => 'you_gave',
            'date' => $yesterday,
        ]));
        $gave->assertOk();
        $gave->assertSee('You Gave (Not Paid)');
        $gave->assertSee('Supplier');
        $gave->assertSee($supplierBill->displayNumber(), false);
        $gave->assertDontSee($pendingCustomer->invoice_number, false);
        $gave->assertDontSee($paidCustomer->invoice_number, false);

        $got = $this->get(route('reports.net-amount.details', [
            'bucket' => 'you_got',
            'date' => $yesterday,
        ]));
        $got->assertOk();
        $got->assertSee('You Got (Pending)');
        $got->assertSee('Customer');
        $got->assertSee($pendingCustomer->invoice_number, false);
        $got->assertDontSee($paidCustomer->invoice_number, false);
        $got->assertDontSee($supplierBill->displayNumber(), false);
    }

    public function test_you_got_excludes_credit_and_debit_notes(): void
    {
        $this->signIn();
        $yesterday = Carbon::yesterday()->toDateString();
        $before = app(DashboardCardService::class)->netAmountYesterdayBreakdown($yesterday)['you_got'];

        $pendingCustomer = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-GOT-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 700,
            'balance' => 700,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
        ]);
        $creditNote = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-CN-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 150,
            'balance' => 150,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
            'is_credit_note' => true,
        ]);
        $debitNote = $this->makeCustomerInvoice([
            'invoice_number' => 'NA-DN-'.uniqid(),
            'invoice_date' => $yesterday,
            'total' => 90,
            'balance' => 90,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
            'is_debit_note' => true,
        ]);

        $after = app(DashboardCardService::class)->netAmountYesterdayBreakdown($yesterday)['you_got'];
        $this->assertEqualsWithDelta(700.0, $after - $before, 0.001);

        $got = $this->get(route('reports.net-amount.details', [
            'bucket' => 'you_got',
            'date' => $yesterday,
        ]));
        $got->assertOk();
        $got->assertSee($pendingCustomer->invoice_number, false);
        $got->assertDontSee($creditNote->invoice_number, false);
        $got->assertDontSee($debitNote->invoice_number, false);
    }

    public function test_invalid_bucket_returns_not_found(): void
    {
        $this->signIn();
        $this->get('/reports/net-amount/invalid')->assertNotFound();
    }
}
