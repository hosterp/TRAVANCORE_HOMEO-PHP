<?php

namespace Tests\Feature;

use App\Models\CashCreditTimerBreak;
use App\Models\CashCreditTimerLog;
use App\Models\CashCreditTimerUserTiming;
use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Services\Pharmacy\CashCreditTimerLogService;
use Tests\TestCase;

class CashCreditTimerLogTest extends TestCase
{
    public function test_timer_logs_index_and_show_match_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'JAMES']);

        $this->actingAs($user);

        $started = now()->setTime(11, 32, 30);
        $ended = now()->setTime(11, 32, 46);

        $log = CashCreditTimerLog::factory()->create([
            'customer_name' => 'JITHIN',
            'invoice_ref' => 'INV/2026/00141',
            'all_users_on_bill' => 'JAMES',
            'worked_by_name' => 'JAMES',
            'started_by_name' => 'JAMES',
            'completed_by_name' => 'JAMES',
            'billing_stage' => 'Full Billing',
            'started_at' => $started,
            'ended_at' => $ended,
            'breaks_count' => 0,
            'total_break_seconds' => 0,
            'work_duration_seconds' => 16,
            'status' => 'done',
        ]);

        CashCreditTimerUserTiming::query()->create([
            'cash_credit_timer_log_id' => $log->id,
            'invoice_no' => $log->displayNumber(),
            'user_id' => $user->id,
            'user_name' => 'JAMES',
            'role' => 'Started',
            'started_at' => $started,
            'ended_at' => $ended,
            'break_seconds' => 0,
            'work_duration_seconds' => 16,
        ]);

        $this->get(route('invoices.timer-logs.index'))
            ->assertOk()
            ->assertSee('Cash/Credit Timer Logs')
            ->assertSee($log->displayNumber())
            ->assertSee('INV/2026/00141')
            ->assertSee('JITHIN');

        $this->get(route('invoices.timer-logs.show', $log))
            ->assertOk()
            ->assertSee('Cash/Credit Timer Logs')
            ->assertSee($log->displayNumber())
            ->assertSee('Invoice Ref')
            ->assertSee('INV/2026/00141')
            ->assertSee('All Users on Bill')
            ->assertSee('Worked By (This Session)')
            ->assertSee('Started By')
            ->assertSee('Completed By')
            ->assertSee('Billing Stage')
            ->assertSee('Full Billing')
            ->assertSee('Start Time')
            ->assertSee('End Time')
            ->assertSee('Breaks')
            ->assertSee('Total Break Time')
            ->assertSee('Session Work Duration')
            ->assertSee('00:16')
            ->assertSee('Status')
            ->assertSee('Done')
            ->assertSee('User Timings')
            ->assertSee('All Bill Sessions')
            ->assertSee('JAMES')
            ->assertSee('Started');

        $this->get(route('invoices.timer-logs.show', ['timer_log' => $log, 'tab' => 'breaks']))
            ->assertOk()
            ->assertSee('No breaks recorded.');
    }

    public function test_breaks_tab_lists_break_rows(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $log = CashCreditTimerLog::factory()->create([
            'breaks_count' => 1,
            'total_break_seconds' => 30,
        ]);
        CashCreditTimerBreak::query()->create([
            'cash_credit_timer_log_id' => $log->id,
            'user_name' => 'JAMES',
            'started_at' => now()->subMinute(),
            'ended_at' => now()->subSeconds(30),
            'duration_seconds' => 30,
            'note' => 'Tea',
        ]);

        $this->get(route('invoices.timer-logs.show', ['timer_log' => $log, 'tab' => 'breaks']))
            ->assertOk()
            ->assertSee('JAMES')
            ->assertSee('00:30')
            ->assertSee('Tea');
    }

    public function test_posting_customer_invoice_creates_timer_log(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'JAMES']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Timer Customer '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 100,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);

        $log = app(CashCreditTimerLogService::class)->recordForInvoice($invoice->fresh('customer'), $user);

        $this->assertNotNull($log->name);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', $log->name);
        $this->assertSame($invoice->id, (int) $log->customer_invoice_id);
        $this->assertSame($customer->name, $log->customer_name);
        $this->assertSame($user->name, $log->worked_by_name);
        $this->assertSame('done', $log->status);
        $this->assertSame(1, $log->userTimings()->count());
        $this->assertSame('Started', $log->userTimings->first()->role);
    }

    public function test_record_for_invoice_uses_hold_restart_work_hours(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'JAMES']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold Restart Customer '.uniqid(),
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 50,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);

        $started = now()->subMinutes(5);
        $holdStart = now()->subMinutes(3);
        $holdEnd = now()->subMinutes(2);
        $ended = now();

        $log = app(CashCreditTimerLogService::class)->recordForInvoice(
            $invoice->fresh('customer'),
            $user,
            timing: [
                'started_at' => $started->toIso8601String(),
                'ended_at' => $ended->toIso8601String(),
                'total_break_seconds' => 60,
                'breaks' => [[
                    'started_at' => $holdStart->toIso8601String(),
                    'ended_at' => $holdEnd->toIso8601String(),
                    'duration_seconds' => 60,
                    'note' => 'Hold',
                ]],
            ],
        );

        $this->assertSame(60, (int) $log->total_break_seconds);
        $this->assertSame(1, (int) $log->breaks_count);
        $this->assertSame(240, (int) $log->work_duration_seconds);
        $this->assertSame(1, $log->breaks()->count());
        $this->assertSame('Hold', $log->breaks->first()->note);
        $this->assertSame(60, (int) $log->breaks->first()->duration_seconds);
    }

    public function test_timing_from_request_parses_hidden_timer_fields(): void
    {
        $service = app(CashCreditTimerLogService::class);

        $timing = $service->timingFromRequest([
            'timer_started_at' => '2026-10-14T10:00:00+05:30',
            'timer_ended_at' => '2026-10-14T10:05:00+05:30',
            'timer_break_seconds' => 30,
            'timer_breaks_json' => json_encode([[
                'started_at' => '2026-10-14T10:02:00+05:30',
                'ended_at' => '2026-10-14T10:02:30+05:30',
                'duration_seconds' => 30,
                'note' => 'Hold',
            ]]),
        ]);

        $this->assertNotNull($timing);
        $this->assertSame(30, $timing['total_break_seconds']);
        $this->assertCount(1, $timing['breaks']);
    }

    public function test_timer_logs_menu_opens_list(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('invoices.timer-logs.index'))
            ->assertOk()
            ->assertSee('Cash/Credit Timer Logs');
    }
}
