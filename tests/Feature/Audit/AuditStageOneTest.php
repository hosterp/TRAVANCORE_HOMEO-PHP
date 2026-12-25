<?php

namespace Tests\Feature\Audit;

use App\Models\Audit;
use App\Models\AuditAction;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\User;
use App\Support\Auditing\AuditActionMapper;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditStageOneTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'audit-stage1-'.uniqid().'@example.local',
            'is_admin' => true,
            'office_key' => 'main',
        ]);
    }

    public function test_back_removing_empty_draft_is_logged_and_labelled(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $draft = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-BACK-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 0,
            'billed_by' => $admin->id,
            'saved_at' => null,
        ]);
        $number = (string) $draft->invoice_number;

        $this->get(route('customer-invoices.index'), [
            'Referer' => route('customer-invoices.edit', $draft),
        ])->assertOk();

        $this->assertNull(CustomerInvoice::query()->find($draft->id));

        $action = AuditAction::query()
            ->where('action', 'back')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('Back (empty draft removed)', $action->action_label);
        $this->assertSame($number, $action->invoice_number);
        $this->assertSame('Back', $action->button);
        $this->assertSame('customer_invoice', $action->module);
        $this->assertSame($admin->id, (int) $action->user_id);

        $page = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $page->assertSee('Back (empty draft removed)')
            ->assertSee('Stock restored:')
            ->assertSee('No');
    }

    public function test_plain_back_is_logged_without_removal(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-PLAIN-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 0,
            'billed_by' => $admin->id,
            'saved_at' => now(),
        ]);
        $number = (string) $invoice->invoice_number;

        $this->get(route('customer-invoices.index'), [
            'Referer' => route('customer-invoices.edit', $invoice),
        ])->assertOk();

        $this->assertNotNull(CustomerInvoice::query()->find($invoice->id));

        $action = AuditAction::query()
            ->where('action', 'back')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('Back', $action->action_label);
        $this->assertSame('Back', $action->button);
        $this->assertSame(0, Audit::query()->where('audit_action_id', $action->id)->where('event', 'deleted')->count());

        $page = $this->get(route('audit-logs.index', [
            'action' => 'back',
            'user_id' => $admin->id,
        ]))->assertOk();
        $page->assertSee('Back')
            ->assertSee('Stock restored:')
            ->assertDontSee('Back (empty draft removed)');
    }

    public function test_legacy_values_show_names_dates_and_empty_dash(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $group = PharmacyGroup::query()->create(['name' => 'Stage1 Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'Stage1 Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Stage1 Packing '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Stage1 Company '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Stage1 Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create(['name' => 'Stage1 Medicine '.uniqid(), 'can_be_sold' => true, 'pharmacy_group_id' => $group->id]);
        $customer = PharmacyCustomer::query()->create(['name' => 'Stage1 Customer '.uniqid()]);
        $supplier = PharmacySupplier::query()->create(['name' => 'Stage1 Supplier '.uniqid()]);
        $doctor = PharmacyDoctor::query()->create(['name' => 'Stage1 Doctor '.uniqid()]);
        $batch = 'STG1-BATCH-'.uniqid();

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'batch' => $batch,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
        ]);

        $number = 'AUD-NAMES-'.uniqid();

        Audit::query()->create([
            'user_type' => User::class,
            'user_id' => $admin->id,
            'event' => 'updated',
            'auditable_type' => PharmacyMedicine::class,
            'auditable_id' => $medicine->id,
            'module' => 'pharmacy_medicine',
            'invoice_number' => $number,
            'url' => '/stage-one-test',
            'ip_address' => '127.0.0.1',
            'old_values' => [
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'rack_id' => $rack->id,
                'entry_stock_id' => $stock->id,
                'pharmacy_customer_id' => $customer->id,
                'pharmacy_supplier_id' => $supplier->id,
                'pharmacy_doctor_id' => $doctor->id,
                'user_id' => $admin->id,
                'invoice_date' => '2026-01-15',
                'empty_field' => null,
            ],
            'new_values' => [
                'medicine_id' => 99999999,
                'invoice_date' => '2026-02-20 14:05:00',
            ],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $page = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();

        $page->assertSee($medicine->name)
            ->assertSee($potency->name)
            ->assertSee($company->name)
            ->assertSee($packing->name)
            ->assertSee($group->name)
            ->assertSee($rack->name)
            ->assertSee($batch)
            ->assertSee($customer->name)
            ->assertSee($supplier->name)
            ->assertSee($doctor->name)
            ->assertSee('15-01-2026')
            ->assertSee('20-02-2026 14:05:00')
            ->assertSee('Unknown (ID 99999999)')
            ->assertSee(Carbon::now('Asia/Kolkata')->format('d-m-Y'))
            ->assertSeeInOrder(['Empty Field', '<td>-</td>'], false);
    }

    public function test_status_changes_show_old_new_and_system_user(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $number = 'AUD-SYSTEM-'.uniqid();

        Audit::query()->create([
            'user_type' => null,
            'user_id' => null,
            'user_name' => null,
            'user_email' => null,
            'event' => 'updated',
            'auditable_type' => CustomerInvoice::class,
            'auditable_id' => 123456,
            'module' => 'customer_invoice',
            'invoice_number' => $number,
            'url' => '/stage-one-test',
            'ip_address' => '127.0.0.1',
            'old_values' => ['state' => 'draft', 'status' => 'draft'],
            'new_values' => ['state' => 'posted', 'status' => 'posted'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $page = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $page->assertSee('System')
            ->assertSee('Status changes')
            ->assertSeeInOrder(['Status changes', 'Draft', 'Posted', 'System'], false);
    }

    public function test_line_changes_show_added_changed_removed_with_old_new_values(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $medicine = PharmacyMedicine::query()->create(['name' => 'Line Med '.uniqid(), 'can_be_sold' => true]);
        $number = 'AUD-LINES-'.uniqid();

        $actionId = DB::table('audit_actions')->insertGetId([
            'action' => 'save',
            'action_label' => 'Save',
            'module' => 'customer_invoice',
            'invoice_number' => $number,
            'page' => '/customer-invoices/1/edit',
            'method' => 'PUT',
            'source' => 'web',
            'route_name' => 'customer-invoices.update',
            'url' => '/customer-invoices/1',
            'result' => 'success',
            'user_type' => User::class,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lines = [
            ['created', [], ['medicine_id' => $medicine->id, 'qty' => 2]],
            ['updated', ['medicine_id' => $medicine->id, 'qty' => 2], ['medicine_id' => $medicine->id, 'qty' => 5]],
            ['deleted', ['medicine_id' => $medicine->id, 'qty' => 5], []],
        ];

        foreach ($lines as [$event, $old, $new]) {
            Audit::query()->create([
                'audit_action_id' => $actionId,
                'user_type' => User::class,
                'user_id' => $admin->id,
                'event' => $event,
                'auditable_type' => 'App\\Models\\CustomerInvoiceLine',
                'auditable_id' => 50,
                'module' => 'customer_invoice_line',
                'invoice_number' => $number,
                'old_values' => $old,
                'new_values' => $new,
                'url' => '/customer-invoices/1',
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $page = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $page->assertSee('Line added')
            ->assertSee('Line changed')
            ->assertSee('Line removed')
            ->assertSee($medicine->name);
    }

    public function test_stock_restored_is_shown_for_back_and_discard(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $number = 'AUD-STOCK-'.uniqid();
        $actionId = DB::table('audit_actions')->insertGetId([
            'action' => 'discard',
            'action_label' => 'Discard',
            'module' => 'customer_invoice',
            'invoice_number' => $number,
            'page' => '/customer-invoices/1/edit',
            'method' => 'POST',
            'source' => 'web',
            'route_name' => 'customer-invoices.discard',
            'url' => '/customer-invoices/1/discard',
            'result' => 'success',
            'user_type' => User::class,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::query()->create([
            'audit_action_id' => $actionId,
            'user_type' => User::class,
            'user_id' => $admin->id,
            'event' => 'stock_in',
            'auditable_type' => EntryStock::class,
            'auditable_id' => 1,
            'module' => 'stock',
            'invoice_number' => $number,
            'old_values' => ['qty_before' => 10],
            'new_values' => [
                'qty_before' => 10,
                'qty_after' => 15,
                'reason' => 'Customer invoice: stock released',
            ],
            'url' => '/test',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $page = $this->get(route('audit-logs.index', ['invoice_number' => $number]))->assertOk();
        $page->assertSee('Stock restored:')
            ->assertSee('Yes');
    }

    public function test_extra_switch_off_disables_stage_one_and_keeps_original_audits(): void
    {
        config(['audit.enabled' => true, 'audit.extra_enabled' => false, 'audit.click_enabled' => false]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $draft = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-OFF-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 0,
            'billed_by' => $admin->id,
            'saved_at' => null,
        ]);
        $number = (string) $draft->invoice_number;

        $request = Request::create('/customer-invoices', 'GET');
        $route = new Route(['GET'], '/customer-invoices', fn () => null);
        $route->name('customer-invoices.index');
        $request->setRouteResolver(fn () => $route);
        $request->headers->set('referer', route('customer-invoices.edit', $draft));

        $this->assertNull(app(AuditActionMapper::class)->resolveBack($request));

        $before = AuditAction::query()->where('action', 'back')->count();

        $this->get(route('customer-invoices.index'), [
            'Referer' => route('customer-invoices.edit', $draft),
        ])->assertOk();

        $this->assertSame($before, AuditAction::query()->where('action', 'back')->count());
        $this->assertNull(CustomerInvoice::query()->find($draft->id));

        $legacy = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $draft->id)
            ->where('event', 'deleted')
            ->first();

        $this->assertNotNull($legacy);
        $this->assertNull($legacy->audit_action_id);
    }
}
