<?php

namespace Tests\Feature\Audit;

use App\Models\Audit;
use App\Models\AuditAction;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditClickTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'audit-click-'.uniqid().'@example.local',
            'is_admin' => true,
            'office_key' => 'main',
        ]);
    }

    public function test_click_endpoint_logs_button_and_shortcut_when_enabled(): void
    {
        config(['audit.click_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $this->postJson(route('audit-clicks.store'), [
            'name' => 'Save',
            'input_type' => 'Mouse',
            'page' => '/customer-invoices/42/edit',
            'route_name' => 'customer-invoices.edit',
            'invoice_number' => 'R0042',
            'result' => 'success',
        ])->assertCreated();

        $mouse = AuditAction::query()->where('action', 'click')->latest('id')->first();
        $this->assertNotNull($mouse);
        $this->assertSame('Save', $mouse->action_label);
        $this->assertSame('Save', $mouse->button);
        $this->assertSame('Mouse', $mouse->input_type);
        $this->assertNull($mouse->shortcut_key);
        $this->assertSame('/customer-invoices/42/edit', $mouse->page);
        $this->assertSame('R0042', $mouse->invoice_number);
        $this->assertSame('success', $mouse->result);
        $this->assertSame('customer_invoice', $mouse->module);
        $this->assertSame($admin->id, (int) $mouse->user_id);

        $this->postJson(route('audit-clicks.store'), [
            'name' => 'Pay',
            'input_type' => 'Keyboard',
            'shortcut_key' => 'F12',
            'page' => '/customer-invoices/42/edit',
            'route_name' => 'customer-invoices.edit',
            'invoice_number' => 'R0042',
            'result' => 'success',
        ])->assertCreated();

        $keyboard = AuditAction::query()->where('action', 'click')->latest('id')->first();
        $this->assertNotNull($keyboard);
        $this->assertSame('Pay', $keyboard->action_label);
        $this->assertSame('Keyboard', $keyboard->input_type);
        $this->assertSame('F12', $keyboard->shortcut_key);

        $page = $this->get(route('audit-logs.index', [
            'from' => Carbon::now('Asia/Kolkata')->toDateString(),
            'to' => Carbon::now('Asia/Kolkata')->toDateString(),
        ]))->assertOk();

        $page->assertSee('Pay')
            ->assertSee('Keyboard')
            ->assertSee('F12');
    }

    public function test_click_endpoint_disabled_switch_writes_no_row(): void
    {
        config(['audit.click_enabled' => false]);

        $this->actingAs($this->admin());
        $before = AuditAction::query()->count();

        $this->postJson(route('audit-clicks.store'), [
            'name' => 'Save',
            'input_type' => 'Mouse',
            'page' => '/customer-invoices/42/edit',
            'route_name' => 'customer-invoices.edit',
        ])->assertOk()->assertJson(['status' => 'disabled']);

        $this->assertSame($before, AuditAction::query()->count());
    }

    public function test_click_cookie_on_non_action_page_creates_click_only_row(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true, 'audit.click_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $payload = [
            'name' => 'New',
            'input_type' => 'Mouse',
            'shortcut_key' => '',
            'page' => '/customer-invoices',
            'route_name' => 'customer-invoices.index',
            'invoice_number' => '',
            'result' => 'success',
            'ts' => (int) floor(microtime(true) * 1000),
        ];

        $this->withUnencryptedCookie('pharmacy_audit_click', json_encode($payload))
            ->get(route('customer-invoices.create'))
            ->assertRedirect();

        $row = AuditAction::query()->where('action', 'click')->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertSame('New', $row->action_label);
        $this->assertSame('Mouse', $row->input_type);
        $this->assertSame('customer_invoice', $row->module);
        $this->assertSame('/customer-invoices', $row->page);
        $this->assertSame('success', $row->result);
        $this->assertSame($admin->id, (int) $row->user_id);
    }

    public function test_click_cookie_enriches_action_row_and_f12_label_without_duplicate(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true, 'audit.click_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-CLICK-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 10,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'mrp' => 10,
            'total' => 10,
        ]);

        $payload = [
            'name' => 'Hold',
            'input_type' => 'Keyboard',
            'shortcut_key' => 'F12',
            'page' => '/customer-invoices/'.$invoice->id.'/edit',
            'route_name' => 'customer-invoices.edit',
            'invoice_number' => (string) $invoice->invoice_number,
            'result' => 'success',
            'ts' => (int) floor(microtime(true) * 1000),
        ];

        $this->withUnencryptedCookie('pharmacy_audit_click', json_encode($payload))
            ->post(route('customer-invoices.discard', $invoice))
            ->assertRedirect(route('customer-invoices.index'));

        $action = AuditAction::query()
            ->where('route_name', 'customer-invoices.discard')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('hold', $action->action);
        $this->assertSame('Hold', $action->action_label);
        $this->assertSame('Hold', $action->button);
        $this->assertSame('Keyboard', $action->input_type);
        $this->assertSame('F12', $action->shortcut_key);
        $this->assertSame('success', $action->result);
        $this->assertSame(
            0,
            AuditAction::query()->where('action', 'click')->where('page', '/customer-invoices/'.$invoice->id.'/edit')->count()
        );
    }

    public function test_extra_switch_true_and_false_keep_original_audits_and_control_stage_one(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        foreach ([false, true] as $extraEnabled) {
            config(['audit.enabled' => true, 'audit.extra_enabled' => $extraEnabled, 'audit.click_enabled' => false]);

            $customer = PharmacyCustomer::query()->create(['name' => 'Switch Customer '.uniqid()]);
            $createdAudit = Audit::query()
                ->where('auditable_type', PharmacyCustomer::class)
                ->where('auditable_id', $customer->id)
                ->where('event', 'created')
                ->first();

            $this->assertNotNull($createdAudit, 'original audit row missing with extra='.($extraEnabled ? 'true' : 'false'));
            $this->assertNull($createdAudit->audit_action_id);

            $invoice = CustomerInvoice::query()->create([
                'invoice_number' => 'AUD-SW-'.uniqid(),
                'invoice_date' => now()->toDateString(),
                'payment_mode' => 'cash',
                'gst_type' => 'minus',
                'state' => 'draft',
                'status' => 'draft',
                'total' => 5,
            ]);
            CustomerInvoiceLine::query()->create([
                'customer_invoice_id' => $invoice->id,
                'qty' => 1,
                'mrp' => 5,
                'total' => 5,
            ]);

            $before = AuditAction::query()->count();
            $this->post(route('customer-invoices.discard', $invoice))
                ->assertRedirect(route('customer-invoices.index'));

            if ($extraEnabled) {
                $this->assertSame($before + 1, AuditAction::query()->count());
                $action = AuditAction::query()->latest('id')->first();
                $this->assertNotNull($action);
                $this->assertSame('discard', $action->action);
                $this->assertSame('success', $action->result);
            } else {
                $this->assertSame($before, AuditAction::query()->count());
                $legacy = Audit::query()
                    ->where('auditable_type', CustomerInvoice::class)
                    ->where('auditable_id', $invoice->id)
                    ->where('event', 'deleted')
                    ->first();
                $this->assertNotNull($legacy);
                $this->assertNull($legacy->audit_action_id);
            }
        }
    }

    public function test_extra_switch_controls_names_and_date_formatting(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $medicine = PharmacyMedicine::query()->create(['name' => 'Switch Med '.uniqid(), 'can_be_sold' => true]);
        $number = 'AUD-VIEW-'.uniqid();

        Audit::query()->create([
            'user_type' => User::class,
            'user_id' => $admin->id,
            'event' => 'updated',
            'auditable_type' => PharmacyMedicine::class,
            'auditable_id' => $medicine->id,
            'module' => 'pharmacy_medicine',
            'invoice_number' => $number,
            'url' => '/switch-test',
            'ip_address' => '127.0.0.1',
            'old_values' => ['medicine_id' => $medicine->id, 'invoice_date' => '2026-01-15'],
            'new_values' => [],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        config(['audit.extra_enabled' => false]);
        $oldPage = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $oldPage->assertSee('2026-01-15');
        $oldPage->assertDontSee('15-01-2026');
        $oldPage->assertDontSee($medicine->name);

        config(['audit.extra_enabled' => true]);
        $newPage = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $newPage->assertSee('15-01-2026');
        $newPage->assertSee($medicine->name);
    }
}
