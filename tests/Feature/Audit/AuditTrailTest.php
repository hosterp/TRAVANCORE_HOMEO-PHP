<?php

namespace Tests\Feature\Audit;

use App\Jobs\WriteAuditBatch;
use App\Models\Audit;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Support\Auditing\AuditLogger;
use App\Support\Auditing\AuditQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $admin = User::where('email', 'admin@homeo.local')->first();

        if (! $admin) {
            return User::factory()->create([
                'email' => 'admin@homeo.local',
                'is_admin' => true,
                'office_key' => 'main',
            ]);
        }

        if (! $admin->isAdmin()) {
            $admin->forceFill(['is_admin' => true])->save();
        }

        return $admin;
    }

    public function test_customer_master_create_and_update_are_logged(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Audit Customer '.uniqid(),
        ]);

        $customer->update(['phone' => '9999999999']);

        $created = Audit::query()
            ->where('auditable_type', PharmacyCustomer::class)
            ->where('auditable_id', $customer->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame('pharmacy_customer', $created->module);
        $this->assertSame($user->id, $created->user_id);

        $updated = Audit::query()
            ->where('auditable_type', PharmacyCustomer::class)
            ->where('auditable_id', $customer->id)
            ->where('event', 'updated')
            ->where('new_values->phone', '9999999999')
            ->first();

        $this->assertNotNull($updated);
        $this->assertArrayNotHasKey('name', $updated->new_values);
    }

    public function test_user_password_and_staff_password_are_never_logged(): void
    {
        $this->actingAs($this->admin());

        $user = User::factory()->create([
            'email' => 'audit-user-'.uniqid().'@example.local',
            'password' => 'PlainSecretPassword123!',
            'staff_password' => 'PlainStaffSecret456!',
            'is_admin' => false,
        ]);

        $audit = Audit::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('user', $audit->module);
        $this->assertArrayNotHasKey('password', $audit->new_values);
        $this->assertArrayNotHasKey('staff_password', $audit->new_values);
        $this->assertStringNotContainsString('PlainSecretPassword123!', json_encode([$audit->old_values, $audit->new_values]));
        $this->assertStringNotContainsString('PlainStaffSecret456!', json_encode([$audit->old_values, $audit->new_values]));

        $user->update([
            'name' => 'Renamed Audit User',
            'password' => Hash::make('AnotherSecret789!'),
            'staff_password' => Hash::make('AnotherStaff789!'),
        ]);

        $updated = Audit::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('event', 'updated')
            ->where('new_values->name', 'Renamed Audit User')
            ->first();

        $this->assertNotNull($updated);
        $this->assertArrayNotHasKey('password', $updated->new_values);
        $this->assertArrayNotHasKey('staff_password', $updated->new_values);
        $this->assertStringNotContainsString('AnotherSecret789!', json_encode([$updated->old_values, $updated->new_values]));
    }

    public function test_payment_and_payment_line_are_logged(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create(['name' => 'Pay Audit '.uniqid()]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/AUD-'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 500,
            'state' => 'draft',
        ]);

        $line = $payment->lines()->create([
            'invoice_number' => 'R-AUD',
            'total' => 500,
            'balance_due' => 500,
            'amount_to_pay' => 500,
            'applied_amount' => 0,
            'balance_after' => 500,
        ]);

        $paymentAudit = Audit::query()
            ->where('auditable_type', PartnerPayment::class)
            ->where('auditable_id', $payment->id)
            ->where('event', 'created')
            ->first();
        $this->assertNotNull($paymentAudit);
        $this->assertSame('partner_payment', $paymentAudit->module);

        $lineAudit = Audit::query()
            ->where('auditable_type', PartnerPaymentLine::class)
            ->where('auditable_id', $line->id)
            ->where('event', 'created')
            ->first();
        $this->assertNotNull($lineAudit);
        $this->assertSame('partner_payment_line', $lineAudit->module);
    }

    public function test_stock_transfer_logs_out_and_in_with_reason(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create(['name' => 'AudTr Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $medicine = PharmacyMedicine::query()->create(['name' => 'AudTr Med '.uniqid(), 'can_be_sold' => true]);
        $potency = PharmacyPotency::query()->create(['name' => 'AudTr Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'AudTr Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'AudTr Co '.uniqid()]);
        $rackA = PharmacyRack::query()->create(['name' => 'AudFrom-'.uniqid()]);
        $rackB = PharmacyRack::query()->create(['name' => 'AudTo-'.uniqid()]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rackA->id,
            'stock' => 40,
            'item_qty' => 40,
            'hold_qty' => 0,
            'batch' => 'AUDTR-'.uniqid(),
            'mrp' => 100,
            'gst_percent' => 5,
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $rackA->id,
            'to_rack_id' => $rackB->id,
            'action' => 'transfer',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $stock->id,
                    'transfer_qty' => 15,
                ],
            ],
        ])->assertRedirect();

        $outAudit = Audit::query()
            ->where('module', 'stock')
            ->where('auditable_id', $stock->id)
            ->where('event', 'stock_transfer')
            ->where('new_values->reason', 'Rack stock transfer out')
            ->first();

        $this->assertNotNull($outAudit);
        $this->assertEquals(40, $outAudit->new_values['qty_before']);
        $this->assertEquals(25, $outAudit->new_values['qty_after']);
        $this->assertNotEmpty($outAudit->new_values['reference']);

        $inAudit = Audit::query()
            ->where('module', 'stock')
            ->where('event', 'stock_transfer')
            ->where('new_values->reason', 'Rack stock transfer in')
            ->where('new_values->medicine_id', $medicine->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($inAudit);
        $this->assertEquals(0, $inAudit->new_values['qty_before']);
        $this->assertEquals(15, $inAudit->new_values['qty_after']);
    }

    public function test_report_view_and_export_are_logged_with_filters(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $this->get(route('reports.sales', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]))->assertOk();

        $viewAudit = Audit::query()
            ->where('module', 'reports')
            ->where('event', 'view_report')
            ->where('new_values->report', 'Sales Report')
            ->latest('id')
            ->first();

        $this->assertNotNull($viewAudit);
        $this->assertSame($user->id, $viewAudit->user_id);
        $this->assertSame('2026-01-01', $viewAudit->new_values['filters']['from']);
        $this->assertSame('2026-01-31', $viewAudit->new_values['filters']['to']);

        $this->get(route('reports.sales.csv', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]))->assertOk();

        $exportAudit = Audit::query()
            ->where('module', 'reports')
            ->where('event', 'export_report')
            ->where('new_values->report', 'Sales Report')
            ->latest('id')
            ->first();

        $this->assertNotNull($exportAudit);
        $this->assertSame('2026-01-01', $exportAudit->new_values['filters']['from']);
    }

    public function test_audit_log_page_is_admin_only_and_filters_by_invoice_number(): void
    {
        $admin = $this->admin();

        $plainUser = User::where('email', '!=', $admin->email)->where('is_admin', false)->first();
        if (! $plainUser) {
            $plainUser = User::factory()->create([
                'email' => 'plain-'.uniqid().'@example.local',
                'is_admin' => false,
            ]);
        }

        $this->actingAs($plainUser)->get(route('audit-logs.index'))->assertForbidden();

        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('audit-logs.index', [
            'invoice_number' => $invoice->invoice_number,
        ]));

        $response->assertOk();
        $response->assertSee($invoice->invoice_number);
        $response->assertSee('Audit Log');
    }

    public function test_queued_audit_keeps_original_user_time_ip_and_writes_after_flush(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        config(['audit.queue.defer' => true]);
        Queue::fake();

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $invoice->update(['payment_mode' => 'credit']);

        $this->assertGreaterThan(0, AuditQueue::pending());

        AuditQueue::flush();

        $pushed = Queue::pushed(WriteAuditBatch::class);
        $this->assertNotEmpty($pushed);
        $job = $pushed->first();

        $entry = collect($job->entries)->first(function ($row) use ($invoice) {
            $new = is_string($row['new_values'] ?? null) ? json_decode($row['new_values'], true) : ($row['new_values'] ?? []);

            return ($row['event'] ?? '') === 'updated'
                && (int) ($row['auditable_id'] ?? 0) === (int) $invoice->id
                && ($new['payment_mode'] ?? null) === 'credit';
        });

        $this->assertNotNull($entry);
        $this->assertSame($user->id, (int) $entry['user_id']);
        $this->assertNotNull($entry['ip_address']);
        $this->assertNotNull($entry['created_at']);
        $originalCreatedAt = $entry['created_at'];

        // Worker runs the job later.
        $job->handle();

        $written = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'updated')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($written);
        $this->assertSame($originalCreatedAt, $written->created_at?->toDateTimeString());
        $this->assertSame('credit', $written->new_values['payment_mode']);
        $this->assertNotNull($written->ip_address);

        config(['audit.queue.defer' => false]);
    }

    public function test_queued_stock_audit_fills_product_and_keeps_before_after(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Queued Stock Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 20,
            'batch' => 'QSTOCK-1',
        ]);

        config(['audit.queue.defer' => true]);
        Queue::fake();

        AuditLogger::stock($stock, 'stock_out', 10.0, 8.0, 'Queue stock test', 'INV-Q1');

        $this->assertSame(1, AuditQueue::pending());

        AuditQueue::flush();

        $job = Queue::pushed(WriteAuditBatch::class)->first();
        $this->assertNotNull($job);
        $job->handle();

        $audit = Audit::query()
            ->where('module', 'stock')
            ->where('event', 'stock_out')
            ->where('invoice_number', 'INV-Q1')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($user->id, (int) $audit->user_id);
        $this->assertSame($medicine->name, $audit->new_values['product']);
        $this->assertSame('QSTOCK-1', $audit->new_values['batch']);
        $this->assertSame(10.0, (float) $audit->new_values['qty_before']);
        $this->assertSame(8.0, (float) $audit->new_values['qty_after']);
        $this->assertSame(-2.0, (float) $audit->new_values['qty_change']);
        $this->assertSame(10.0, (float) $audit->old_values['stock']);
        $this->assertSame($medicine->name, $audit->old_values['product']);
        $this->assertNotNull($audit->created_at);

        config(['audit.queue.defer' => false]);
    }

    public function test_holding_invoice_post_logs_hold_qty_cleared(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Log Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 8,
            'item_qty' => 10,
            'hold_qty' => 2,
            'mrp' => 10,
            'batch' => 'HOLD-LOG-1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);
        $invoice->lines()->create([
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'HOLD-LOG-1',
            'qty' => 2,
            'mrp' => 10,
            'tax_percent' => 0,
        ]);

        app(CustomerInvoiceService::class)->post($invoice->fresh('lines'), $user);

        $this->assertSame(0.0, (float) $stock->fresh()->hold_qty);

        $audit = Audit::query()
            ->where('module', 'stock')
            ->where('event', 'stock_hold_clear')
            ->where('auditable_id', $stock->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($invoice->displayNumber(), $audit->invoice_number);
        $this->assertSame(2.0, (float) $audit->new_values['hold_qty_before']);
        $this->assertSame(0.0, (float) $audit->new_values['hold_qty_after']);
        $this->assertSame(2.0, (float) $audit->old_values['hold_qty']);
        $this->assertSame(8.0, (float) $audit->new_values['qty_before']);
        $this->assertSame(8.0, (float) $audit->new_values['qty_after']);
        $this->assertSame('Holding invoice posted: hold quantity cleared', $audit->new_values['reason']);
    }

    public function test_audit_menu_item_is_admin_only(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('pharmacy.home'))->assertOk()->assertSee('Audit Log');

        $plainUser = User::factory()->create([
            'email' => 'plain-menu-'.uniqid().'@example.local',
            'is_admin' => false,
        ]);

        $this->actingAs($plainUser)->get(route('pharmacy.home'))->assertOk()->assertDontSee('Audit Log');
    }
}
