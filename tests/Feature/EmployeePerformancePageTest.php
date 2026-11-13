<?php

namespace Tests\Feature;

use App\Models\CashCreditTimerLog;
use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeePerformancePageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_lists_employees_with_view_bills_and_status_legend(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $worker = User::factory()->create([
            'name' => 'Perf Worker '.uniqid(),
            'email' => 'perf-worker-'.uniqid().'@homeo.local',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('employee-performance.index'));
        $response->assertOk();
        $response->assertSee('Employee Performance');
        $response->assertSee('KPI Dashboard');
        $response->assertSee('Color &amp; Status Reference:', false);
        $response->assertSee('Walk-in / Cash');
        $response->assertSee('Credit unpaid');
        $response->assertSee('Credit paid');
        $response->assertSee('Draft');
        $response->assertSee('View Bills');
        $response->assertSee($worker->name);
        $response->assertSee(route('employee-performance.bills', $worker), false);
        $response->assertSee(route('employee-performance.kpi'), false);
    }

    public function test_bills_page_shows_employee_heading_date_filters_and_work_hours(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $worker = User::factory()->create([
            'name' => 'JAMES '.uniqid(),
            'email' => 'james-perf-'.uniqid().'@homeo.local',
        ]);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Perf Customer '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'billed_by' => $worker->id,
            'invoice_number' => 'RPERF-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
            'total' => 250,
            'balance' => 250,
        ]);

        CashCreditTimerLog::query()->create([
            'customer_invoice_id' => $invoice->id,
            'invoice_ref' => $invoice->invoice_number,
            'customer_name' => $customer->name,
            'worked_by_user_id' => $worker->id,
            'worked_by_name' => $worker->name,
            'started_by_user_id' => $worker->id,
            'started_by_name' => $worker->name,
            'completed_by_user_id' => $worker->id,
            'completed_by_name' => $worker->name,
            'billing_stage' => 'full',
            'started_at' => now()->subMinutes(12),
            'ended_at' => now(),
            'breaks_count' => 0,
            'total_break_seconds' => 0,
            'work_duration_seconds' => 12 * 60 + 34,
            'status' => 'done',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('employee-performance.bills', [
            'user' => $worker,
            'date_from' => now()->subDays(7)->toDateString(),
            'date_to' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee($worker->name);
        $response->assertSee('Date From');
        $response->assertSee('Date To');
        $response->assertSee('Search');
        $response->assertSee('Invoice Date');
        $response->assertSee('Work Hours');
        $response->assertSee('12:34');
        $response->assertSee($invoice->invoice_number);
        $response->assertSee($customer->name);
        $response->assertSee('Open');
        $response->assertSee('View');
        $response->assertSee('is-credit-row', false);
        $response->assertSee(route('customer-invoices.edit', $invoice), false);
    }

    public function test_kpi_dashboard_still_shows_today_breakdown(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $this->actingAs($admin);

        $response = $this->get(route('employee-performance.kpi'));
        $response->assertOk();
        $response->assertSee('KPI Dashboard');
        $response->assertSee('Invoice Count');
        $response->assertSee('Total Amount');
        $response->assertSee('Worker Count');
        $response->assertSee('Performance graph');
        $response->assertSee('id="employee-performance-graph"', false);
        $response->assertSee('id="employee-performance-chart"', false);
        $response->assertSee('id="employee-performance-chart-data"', false);
        $response->assertSee('Per-employee breakdown');
        $response->assertSee(route('employee-performance.index'), false);
        $response->assertSee('Chart.js', false);
    }

    public function test_kpi_performance_graph_includes_employee_chart_data(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $worker = PharmacyResponsible::query()->create([
            'name' => 'Graph Worker '.uniqid(),
        ]);

        CustomerInvoice::query()->create([
            'invoice_number' => 'GRAPH-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'responsible_person_id' => $worker->id,
            'total' => 750,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('employee-performance.kpi'));
        $response->assertOk();
        $chart = $response->viewData('chart');
        $this->assertContains($worker->name, $chart['labels']);
        $this->assertContains(750.0, array_map('floatval', $chart['amounts']));
        $response->assertSee($worker->name, false);
    }
}
