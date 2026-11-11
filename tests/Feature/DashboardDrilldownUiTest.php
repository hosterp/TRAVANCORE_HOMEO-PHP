<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyHomeCard;
use App\Models\PharmacyResponsible;
use App\Models\User;
use App\Services\Pharmacy\DashboardCardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardDrilldownUiTest extends TestCase
{
    use DatabaseTransactions;

    private function signIn(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    private function makeInvoice(array $attributes = []): CustomerInvoice
    {
        return CustomerInvoice::query()->create($attributes + [
            'invoice_number' => 'DD-'.uniqid(),
            'invoice_date' => now()->toDateString(),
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

    public function test_net_amount_card_shows_you_gave_and_you_got(): void
    {
        $this->signIn();
        $service = app(DashboardCardService::class);
        $before = $service->netAmountYesterdayBreakdown();
        $yesterday = now()->subDay()->toDateString();

        $this->makeInvoice([
            'invoice_date' => $yesterday,
            'total' => 500,
            'balance' => 0,
            'payment_state' => 'paid',
        ]);
        $this->makeInvoice([
            'invoice_date' => $yesterday,
            'total' => 900,
            'balance' => 300,
            'payment_mode' => 'credit',
            'payment_state' => 'not_paid',
        ]);

        $after = $service->netAmountYesterdayBreakdown();
        $this->assertEqualsWithDelta(500.0, $after['you_got'] - $before['you_got'], 0.001);
        $this->assertEqualsWithDelta(300.0, $after['you_gave'] - $before['you_gave'], 0.001);

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'Net Amount (Yesterday)', 'sequence' => 1]);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee('You Gave');
        $response->assertSee('You Got');
        $response->assertSee('₹ '.number_format($after['you_got'], 2));
        $response->assertSee('₹ '.number_format($after['you_gave'], 2));
    }

    public function test_dashboard_detail_pages_have_back_to_home_button(): void
    {
        $this->signIn();
        $home = route('pharmacy.home');

        foreach ([
            route('unpaid-dues.index'),
            route('stock-alerts.low-stock'),
            route('stock-alerts.expired'),
            route('employee-performance.index'),
            route('payment-book.index'),
            route('customer-invoices.index'),
            route('partner-payments.index'),
            route('cheque-entries.index', ['filter' => 'today_clearance']),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('href="'.$home.'"', false);
            $response->assertSee('Back');
        }
    }

    public function test_credit_payment_history_opens_customer_payment_tree(): void
    {
        $this->signIn();

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'Credit Payment History', 'sequence' => 40]);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee(route('partner-payments.index'), false);
        $response->assertDontSee('credit_only=1', false);

        $tree = $this->get(route('partner-payments.index'));
        $tree->assertOk();
        $tree->assertSee('payment-tree-table', false);
        $tree->assertDontSee('Credit customers only');
        $tree->assertSee('Paid');
        $tree->assertSee('Cancelled');
    }

    public function test_payment_book_type_and_customer_fields_work_together(): void
    {
        $this->signIn();

        $creditCustomer = PharmacyCustomer::query()->create([
            'name' => 'PB Credit '.uniqid(),
            'is_credit_customer' => true,
        ]);
        $normalCustomer = PharmacyCustomer::query()->create([
            'name' => 'PB Normal '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $response = $this->get(route('payment-book.index'));
        $response->assertOk();
        $response->assertSee('id="payment-book-customer-type"', false);
        $response->assertSee('id="payment-book-customer"', false);
        $response->assertSee($creditCustomer->name);
        $response->assertSee($normalCustomer->name);
        $response->assertSee('data-credit="1"', false);

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'id="payment-book-customer"'),
            strpos($content, 'id="payment-book-customer-type"'),
        );

        $credit = $this->post(route('payment-book.search'), [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'customer_type' => 'credit',
            'pharmacy_customer_id' => $creditCustomer->id,
        ]);
        $credit->assertOk();

        $this->assertSame('credit', $credit->viewData('filters')['customer_type']);
        $this->assertMatchesRegularExpression(
            '/<option\s+value="'.$normalCustomer->id.'"[^>]*\shidden disabled/',
            $credit->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<option\s+value="'.$creditCustomer->id.'"[^>]*\shidden disabled/',
            $credit->getContent(),
        );
    }

    public function test_customer_invoice_payment_history_has_search_and_status_reference(): void
    {
        $this->signIn();

        $customer = PharmacyCustomer::query()->create(['name' => 'Searchable Cust '.uniqid()]);
        $other = PharmacyCustomer::query()->create(['name' => 'Other Cust '.uniqid()]);
        $match = $this->makeInvoice(['pharmacy_customer_id' => $customer->id, 'invoice_number' => 'SRCH-'.uniqid()]);
        $miss = $this->makeInvoice(['pharmacy_customer_id' => $other->id, 'invoice_number' => 'MISS-'.uniqid()]);

        $response = $this->get(route('customer-invoices.index'));
        $response->assertOk();
        $response->assertSee('type="search"', false);
        $response->assertSee('Color &amp; Status Reference', false);
        $response->assertSee('Cancelled');

        $byNumber = $this->get(route('customer-invoices.index', ['q' => $match->invoice_number]));
        $byNumber->assertOk();
        $byNumber->assertSee($match->invoice_number);
        $byNumber->assertDontSee($miss->invoice_number);

        $byCustomer = $this->get(route('customer-invoices.index', ['q' => $customer->name]));
        $byCustomer->assertSee($match->invoice_number);
        $byCustomer->assertDontSee($miss->invoice_number);
    }

    public function test_payment_history_card_includes_b2b_invoices(): void
    {
        $this->signIn();

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'Payment History', 'sequence' => 60]);

        $regularCustomer = PharmacyCustomer::query()->create([
            'name' => 'PH Regular '.uniqid(),
            'is_b2b' => false,
        ]);
        $b2bCustomer = PharmacyCustomer::query()->create([
            'name' => 'PH B2B '.uniqid(),
            'is_b2b' => true,
        ]);
        $regular = $this->makeInvoice([
            'pharmacy_customer_id' => $regularCustomer->id,
            'invoice_number' => 'PHREG-'.uniqid(),
            'is_b2b_invoice' => false,
        ]);
        $b2b = $this->makeInvoice([
            'pharmacy_customer_id' => $b2bCustomer->id,
            'invoice_number' => 'PHB2B-'.uniqid(),
            'is_b2b_invoice' => true,
        ]);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee(route('customer-invoices.index', ['include_b2b' => 1]), false);

        $cashOnly = $this->get(route('customer-invoices.index', ['q' => $b2bCustomer->name]));
        $cashOnly->assertOk();
        $cashOnly->assertDontSee('data-href="'.route('b2b-invoices.edit', $b2b).'"', false);
        $cashOnly->assertDontSee('data-href="'.route('customer-invoices.edit', $b2b).'"', false);

        $history = $this->get(route('customer-invoices.index', [
            'include_b2b' => 1,
            'q' => $b2bCustomer->name,
        ]));
        $history->assertOk();
        $history->assertSee('Payment History');
        $history->assertSee($b2b->invoice_number, false);
        $history->assertSee('data-href="'.route('b2b-invoices.edit', $b2b).'"', false);

        $historyRegular = $this->get(route('customer-invoices.index', [
            'include_b2b' => 1,
            'q' => $regularCustomer->name,
        ]));
        $historyRegular->assertOk();
        $historyRegular->assertSee($regular->invoice_number, false);
        $historyRegular->assertSee('data-href="'.route('customer-invoices.edit', $regular).'"', false);
    }

    public function test_customer_partner_payment_history_has_search_and_status_reference(): void
    {
        $this->signIn();

        $customer = PharmacyCustomer::query()->create([
            'name' => 'History Cust '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $response = $this->get(route('partner-payments.customer-history', $customer));
        $response->assertOk();
        $response->assertSee('id="cpay-history-search-input"', false);
        $response->assertSee('Status Reference');
        $response->assertSee('Partially Paid');
        $response->assertSee('Bounced');
    }

    public function test_store_cards_link_to_office_stock_or_transfer(): void
    {
        $this->signIn();

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'STORE1', 'sequence' => 120]);
        PharmacyHomeCard::query()->create(['name' => 'STORE2', 'sequence' => 130]);

        $service = app(DashboardCardService::class);
        $cards = collect($service->getCards())->keyBy('name');

        $this->assertSame(route('stock.entries.index', ['office' => 'main']), $cards['STORE1']['detail_route']);
        $this->assertNotSame('Offline', $cards['STORE1']['count_display']);
        $this->assertSame(route('stock.transfers.create'), $cards['STORE2']['detail_route']);
        $this->assertSame('Offline', $cards['STORE2']['count_display']);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee('View Details');
        $response->assertDontSee('Coming soon');
        $response->assertSee(route('stock.entries.index', ['office' => 'main']), false);
        $response->assertSee(route('stock.transfers.create'), false);
    }

    public function test_employee_performance_shows_kpi_dashboard_and_breakdown(): void
    {
        $this->signIn();
        $response = $this->get(route('employee-performance.kpi'));
        $beforeKpi = $response->viewData('kpi');

        $workerA = PharmacyResponsible::query()->create(['name' => 'Perf Worker A '.uniqid()]);
        $workerB = PharmacyResponsible::query()->create(['name' => 'Perf Worker B '.uniqid()]);

        foreach ([[$workerA, 200], [$workerA, 300], [$workerB, 400]] as [$worker, $total]) {
            $this->makeInvoice([
                'responsible_person_id' => $worker->id,
                'total' => $total,
            ]);
        }

        $response = $this->get(route('employee-performance.kpi'));
        $response->assertOk();
        $response->assertSee('Invoice Count');
        $response->assertSee('Total Amount');
        $response->assertSee('Worker Count');
        $response->assertSee('Per-employee breakdown');
        $response->assertSee($workerA->name);
        $response->assertSee($workerB->name);

        $kpi = $response->viewData('kpi');
        $this->assertSame($beforeKpi['invoice_count'] + 3, $kpi['invoice_count']);
        $this->assertEqualsWithDelta($beforeKpi['total_amount'] + 900, $kpi['total_amount'], 0.001);
        $this->assertSame($beforeKpi['worker_count'] + 2, $kpi['worker_count']);

        $employees = collect($response->viewData('employees'))->keyBy('employee_id');
        $this->assertSame(2, $employees[$workerA->id]['invoice_count']);
        $this->assertEqualsWithDelta(500.0, $employees[$workerA->id]['total_amount'], 0.001);
        $this->assertSame(1, $employees[$workerB->id]['invoice_count']);
    }
}
