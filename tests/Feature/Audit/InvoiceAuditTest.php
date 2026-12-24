<?php

namespace Tests\Feature\Audit;

use App\Models\Audit;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Services\Pharmacy\SupplierInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceAuditTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'admin@homeo.local')->firstOrFail();
    }

    public function test_customer_invoice_create_update_delete_is_logged(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $created = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame('customer_invoice', $created->module);
        $this->assertSame($invoice->invoice_number, $created->invoice_number);
        $this->assertSame($user->id, $created->user_id);
        $this->assertSame($user->email, $created->user_email);
        $this->assertNotNull($created->ip_address);
        $this->assertNotNull($created->url);

        $invoice->update(['payment_mode' => 'credit']);

        $updated = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'updated')
            ->where('new_values->payment_mode', 'credit')
            ->first();

        $this->assertNotNull($updated);
        $this->assertArrayHasKey('payment_mode', $updated->new_values);
        $this->assertSame('cash', $updated->old_values['payment_mode']);
        $this->assertArrayNotHasKey('gst_type', $updated->new_values);

        $invoice->delete();

        $deleted = Audit::query()
            ->where('auditable_type', CustomerInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'deleted')
            ->first();

        $this->assertNotNull($deleted);
        $this->assertSame($invoice->invoice_number, $deleted->invoice_number);
    }

    public function test_supplier_invoice_and_line_are_logged(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Audit Supplier '.uniqid()])->id;

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Audit Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 10,
            'u_price' => 10,
            'tax_percent' => 0,
            'grand_total' => 100,
        ]);

        $headerAudit = Audit::query()
            ->where('auditable_type', SupplierInvoice::class)
            ->where('auditable_id', $invoice->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($headerAudit);
        $this->assertSame('supplier_invoice', $headerAudit->module);
        $this->assertSame($invoice->displayNumber(), $headerAudit->invoice_number);

        $lineAudit = Audit::query()
            ->where('auditable_type', SupplierInvoiceLine::class)
            ->where('auditable_id', $line->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($lineAudit);
        $this->assertSame('supplier_invoice_line', $lineAudit->module);
        $this->assertSame($invoice->displayNumber(), $lineAudit->invoice_number);
    }

    public function test_customer_invoice_stock_change_logs_before_after_reason_and_invoice(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Audit Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Audit Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Audit Packing '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Audit Company '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Audit Stock Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 50,
            'batch' => 'AUDIT-B1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $invoice->lines()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'AUDIT-B1',
            'qty' => 3,
            'mrp' => 50,
        ]);

        app(CustomerInvoiceService::class)->allocateStockForInvoice($invoice->fresh('lines'));

        $stockAudit = Audit::query()
            ->where('module', 'stock')
            ->where('auditable_id', $stock->id)
            ->where('event', 'stock_out')
            ->latest('id')
            ->first();

        $this->assertNotNull($stockAudit);
        $this->assertSame($medicine->name, $stockAudit->new_values['product']);
        $this->assertSame('AUDIT-B1', $stockAudit->new_values['batch']);
        $this->assertEquals(10, $stockAudit->new_values['qty_before']);
        $this->assertEquals(7, $stockAudit->new_values['qty_after']);
        $this->assertNotEmpty($stockAudit->new_values['reason']);
        $this->assertSame($invoice->displayNumber(), $stockAudit->invoice_number);
    }

    public function test_supplier_invoice_stock_sync_logs_batch_addition(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Audit Sync Supplier '.uniqid()])->id;

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Audit Sync Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'received_qty' => 12,
            'qty' => 12,
            'mrp' => 10,
            'u_price' => 10,
            'tax_percent' => 0,
            'grand_total' => 120,
            'line_uid' => (string) Str::uuid(),
            'batch' => 'AUDIT-S1',
        ]);

        app(SupplierInvoiceService::class)->syncStockFromInvoice($invoice->fresh('lines'));

        $stockAudit = Audit::query()
            ->where('module', 'stock')
            ->where('invoice_number', $invoice->displayNumber())
            ->where('event', 'stock_in')
            ->latest('id')
            ->first();

        $this->assertNotNull($stockAudit);
        $this->assertSame('AUDIT-S1', $stockAudit->new_values['batch']);
        $this->assertEquals(0, $stockAudit->new_values['qty_before']);
        $this->assertEquals(12, $stockAudit->new_values['qty_after']);
        $this->assertNotEmpty($stockAudit->new_values['reason']);
    }

    public function test_login_logout_and_failed_login_are_logged_without_password(): void
    {
        $user = $this->admin();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-secret-password-123',
        ]);

        $failed = Audit::query()->where('event', 'failed_login')->latest('id')->first();
        $this->assertNotNull($failed);
        $this->assertSame('auth', $failed->module);
        $this->assertSame($user->email, $failed->new_values['email']);
        $this->assertStringNotContainsString('wrong-secret-password-123', json_encode([$failed->old_values, $failed->new_values, $failed->url]));
        $this->assertNotNull($failed->ip_address);

        Auth::login($user);

        $login = Audit::query()->where('event', 'login')->latest('id')->first();
        $this->assertNotNull($login);
        $this->assertSame('auth', $login->module);
        $this->assertSame($user->id, $login->user_id);

        Auth::logout();

        $logout = Audit::query()->where('event', 'logout')->latest('id')->first();
        $this->assertNotNull($logout);
        $this->assertSame($user->id, $logout->user_id);
    }
}
