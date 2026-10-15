<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WorkTimerEditSaveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_edit_save_with_end_keeps_timer_ended_in_session_and_edit_view(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
            'timer_started_at' => '2026-10-15T10:00:00.000Z',
            'timer_ended_at' => '2026-10-15T10:05:00.000Z',
            'timer_status' => 'ended',
            'timer_break_seconds' => 0,
            'timer_breaks_json' => '[]',
            'timer_work_ms' => 300000,
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertEquals('ended', session('cci_work_timer_'.$invoice->id)['status']);
        $this->assertEquals('2026-10-15T10:05:00.000Z', session('cci_work_timer_'.$invoice->id)['endedAt']);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('name="timer_status"', false);
        $edit->assertSee('value="ended"', false);
        $edit->assertSee('2026-10-15T10:05:00.000Z', false);
        $edit->assertSee('serverTimerState', false);
        $edit->assertSee('"status":"ended"', false);
    }
}
