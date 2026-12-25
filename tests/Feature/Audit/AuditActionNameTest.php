<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\CaptureAuditAction;
use App\Models\Audit;
use App\Models\AuditAction;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\User;
use App\Support\Auditing\AuditActionMapper;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AuditActionNameTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'audit-action-'.uniqid().'@example.local',
            'is_admin' => true,
            'office_key' => 'main',
        ]);
    }

    private function requestFor(string $method, string $uri, string $routeName): Request
    {
        $request = Request::create($uri, $method);
        $route = new Route([$method], '/'.ltrim($uri, '/'), fn () => null);
        $route->name($routeName);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    public function test_action_mapper_returns_real_action_names(): void
    {
        $cases = [
            ['POST', '/customer-invoices/1/discard', 'customer-invoices.discard', 'discard', 'Discard'],
            ['POST', '/customer-invoices/1/cancel', 'customer-invoices.cancel', 'cancel', 'Cancel'],
            ['POST', '/customer-invoices/1/hold', 'customer-invoices.hold', 'hold', 'Hold'],
            ['POST', '/customer-invoices/1/post', 'customer-invoices.post', 'post', 'Post'],
            ['POST', '/customer-invoices/1/pay', 'customer-invoices.pay', 'pay', 'Pay'],
            ['POST', '/customer-invoices/1/verify', 'customer-invoices.verify', 'verify', 'Verify'],
            ['POST', '/customer-invoices/1/lines/restock', 'customer-invoices.lines.restock', 'delete_line', 'Delete Line'],
            ['POST', '/customer-invoices', 'customer-invoices.store', 'save', 'Save'],
            ['PUT', '/customer-invoices/1', 'customer-invoices.update', 'save', 'Save'],
            ['POST', '/masters/potencies', 'masters.potencies.store', 'create', 'Create'],
            ['PUT', '/masters/potencies/1', 'masters.potencies.update', 'update', 'Update'],
            ['DELETE', '/masters/potencies/1', 'masters.potencies.destroy', 'delete', 'Delete'],
            ['GET', '/customer-invoices/1/print', 'customer-invoices.print', 'print', 'Print (F10)'],
            ['GET', '/reports/sales/csv', 'reports.sales.csv', 'export', 'Export'],
            ['GET', '/reports/sales', 'reports.sales', 'view_report', 'View Report'],
        ];

        $mapper = app(AuditActionMapper::class);

        foreach ($cases as [$method, $uri, $routeName, $actionKey, $label]) {
            $resolved = $mapper->resolve($this->requestFor($method, $uri, $routeName));

            $this->assertNotNull($resolved, 'No action for '.$routeName);
            $this->assertSame($actionKey, $resolved['action'], $routeName);
            $this->assertSame($label, $resolved['label'], $routeName);
        }
    }

    public function test_discard_is_logged_as_discard_with_linked_audits_and_no_raw_json(): void
    {
        config(['audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-DISCARD-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'mrp' => 10,
            'total' => 10,
        ]);

        $this->post(route('customer-invoices.discard', $invoice))
            ->assertRedirect(route('customer-invoices.index'));

        $action = AuditAction::query()
            ->where('route_name', 'customer-invoices.discard')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('discard', $action->action);
        $this->assertSame('Discard', $action->action_label);
        $this->assertSame('success', $action->result);
        $this->assertSame($admin->id, (int) $action->user_id);
        $this->assertSame($invoice->invoice_number, $action->invoice_number);

        $child = Audit::query()
            ->where('audit_action_id', $action->id)
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'deleted')
            ->first();

        $this->assertNotNull($child);

        $page = $this->get(route('audit-logs.index', [
            'invoice_number' => $invoice->invoice_number,
        ]));

        $page->assertOk();
        $page->assertSee('Discard');
        $page->assertDontSee('<pre', false);
    }

    public function test_failed_action_is_recorded_when_the_save_is_rolled_back(): void
    {
        config(['audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $request = $this->requestFor('POST', '/customer-invoices/1/discard', 'customer-invoices.discard');
        $this->assertNotNull(app(AuditActionMapper::class)->resolve($request));
        $middleware = app(CaptureAuditAction::class);

        try {
            $middleware->handle($request, function () {
                DB::beginTransaction();
                try {
                    CustomerInvoice::query()->create([
                        'invoice_date' => now()->toDateString(),
                        'gst_type' => 'minus',
                        'payment_mode' => 'cash',
                        'state' => 'draft',
                        'status' => 'draft',
                    ]);
                } finally {
                    DB::rollBack();
                }

                throw new RuntimeException('rollback test');
            });

            $this->fail('The middleware must rethrow the action exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('rollback test', $exception->getMessage());
        }

        $action = AuditAction::query()
            ->where('route_name', 'customer-invoices.discard')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('discard', $action->action);
        $this->assertSame('Discard', $action->action_label);
        $this->assertSame('failed', $action->result);
        $this->assertSame($admin->id, (int) $action->user_id);
    }

    public function test_switch_off_keeps_original_behaviour_and_creates_no_action_row(): void
    {
        config(['audit.extra_enabled' => false]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-OFF-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->post(route('customer-invoices.discard', $invoice))
            ->assertRedirect(route('customer-invoices.index'));

        $this->assertDatabaseMissing('customer_invoices', ['id' => $invoice->id]);
        $this->assertSame(0, AuditAction::query()->where('route_name', 'customer-invoices.discard')->count());

        $legacy = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'deleted')
            ->first();

        $this->assertNotNull($legacy);
        $this->assertNull($legacy->audit_action_id);

        config(['audit.extra_enabled' => true]);
    }

    public function test_untokenized_flutter_action_is_logged_as_unverified_flutter(): void
    {
        config(['audit.extra_enabled' => true]);

        $this->postJson('/api/flutter/add_to_invoice', [])->assertStatus(500);

        $action = AuditAction::query()
            ->where('source', 'api')
            ->where('action', 'add_to_invoice')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('Unverified Flutter', $action->user_name);
        $this->assertNull($action->user_id);
        $this->assertSame('failed', $action->result);
        $this->assertSame('Add to Invoice', $action->action_label);
    }

    public function test_tokenized_flutter_action_uses_token_owner_and_never_stores_the_token(): void
    {
        config(['audit.extra_enabled' => true]);

        $user = User::factory()->create([
            'email' => 'flutter-owner-'.uniqid().'@example.local',
            'office_key' => 'main',
        ]);
        $token = $user->createToken('flutter')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/flutter/add_to_invoice', [])
            ->assertStatus(500);

        $action = AuditAction::query()
            ->where('source', 'api')
            ->where('action', 'add_to_invoice')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame($user->id, (int) $action->user_id);
        $this->assertSame($user->name, $action->user_name);
        $this->assertSame('failed', $action->result);
        $this->assertStringNotContainsString($token, json_encode($action->getAttributes()));
    }

    public function test_print_route_is_logged_as_print_f10_and_url_has_no_secret_query(): void
    {
        config(['audit.extra_enabled' => true]);

        $admin = $this->admin();
        $this->actingAs($admin);

        $invoice = CustomerInvoice::query()->create([
            'invoice_number' => 'AUD-PRINT-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 50,
        ]);

        $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
            'token' => 'SECRET-PRINT-TOKEN',
        ]))->assertOk();

        $action = AuditAction::query()
            ->where('route_name', 'customer-invoices.print')
            ->latest('id')
            ->first();

        $this->assertNotNull($action);
        $this->assertSame('print', $action->action);
        $this->assertSame('Print (F10)', $action->action_label);
        $this->assertSame('success', $action->result);
        $this->assertSame($invoice->invoice_number, $action->invoice_number);
        $this->assertStringNotContainsString('SECRET-PRINT-TOKEN', (string) $action->url);
        $this->assertStringNotContainsString('SECRET-PRINT-TOKEN', json_encode($action->getAttributes()));
    }
}
