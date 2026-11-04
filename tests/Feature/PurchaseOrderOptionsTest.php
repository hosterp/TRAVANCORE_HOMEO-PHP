<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class PurchaseOrderOptionsTest extends TestCase
{
    public function test_options_lists_purchase_orders_for_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'PO Opt Supplier '.uniqid()]);
        $other = PharmacySupplier::query()->create(['name' => 'Other PO Supplier '.uniqid()]);

        $mine = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);
        $draft = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'draft',
        ]);
        PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $other->id,
            'state' => 'order',
        ]);

        $response = $this->getJson(route('purchase-orders.options', [
            'pharmacy_supplier_id' => $supplier->id,
        ]));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $mine->id,
            'name' => $mine->name,
        ]);
        $response->assertJsonFragment([
            'id' => $draft->id,
            'name' => $draft->name,
        ]);
        // All open POs stay listed (linked to purchase_orders); supplier's POs sort first.
        $orderIds = collect($response->json('orders'))->pluck('id')->all();
        $this->assertContains($mine->id, $orderIds);
        $this->assertContains($draft->id, $orderIds);
        $this->assertContains(
            route('purchase-orders.show', $mine),
            collect($response->json('orders'))->pluck('url')->all()
        );
        $preferred = collect($response->json('orders'))->take(2)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$mine->id, $draft->id], $preferred);
    }

    public function test_options_lists_all_purchase_order_numbers_without_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Any PO Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);

        $response = $this->getJson(route('purchase-orders.options'));
        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $order->id,
            'name' => $order->name,
        ]);
        $this->assertNotEmpty($response->json('orders'));
    }

    public function test_supplier_invoice_form_lists_supplier_purchase_orders(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Inv PO Supplier '.uniqid()]);
        $other = PharmacySupplier::query()->create(['name' => 'Other Inv PO Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);
        $draft = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'draft',
        ]);
        $otherOrder = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $other->id,
            'state' => 'order',
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'INV-PO-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->get(route('supplier-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('list="po-number-suggestions"', false)
            ->assertSee('id="po-number-suggestions"', false)
            ->assertDontSee('<select id="po-number"', false)
            ->assertSee($order->name)
            ->assertSee($draft->name)
            ->assertSee($otherOrder->name)
            ->assertSee($other->name)
            ->assertSee('refreshPurchaseOrders', false)
            ->assertSee('lookupPurchaseOrderMeta', false)
            ->assertDontSee('id="po-number-open"', false);
    }

    public function test_supplier_invoice_form_lists_purchase_order_numbers_without_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Loose PO Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'purchased',
        ]);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->get(route('supplier-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('list="po-number-suggestions"', false)
            ->assertSee($order->name);
    }

    public function test_supplier_invoice_can_save_selected_purchase_order(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Save PO Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'BILL-PO-1',
            'po_number' => $order->name,
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertRedirect(route('supplier-invoices.edit', $invoice));

        $this->assertSame($order->name, $invoice->fresh()->po_number);
    }

    public function test_supplier_invoice_can_save_free_typed_po_number(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Free PO Supplier '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $typed = 'MANUAL-PO-'.uniqid();

        $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'BILL-FREE-PO-1',
            'po_number' => $typed,
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertRedirect(route('supplier-invoices.edit', $invoice));

        // ForceUppercaseInput stores free-typed PO references in uppercase.
        $this->assertSame(strtoupper($typed), $invoice->fresh()->po_number);
    }

    public function test_copy_lines_returns_purchase_order_lines_for_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Copy PO Supplier '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Copy PO Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Copy PO Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Copy PO Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Copy PO Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Copy PO Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Copy PO Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);
        PurchaseOrderLine::query()->create([
            'purchase_order_id' => $order->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'qty' => 100,
        ]);

        $response = $this->getJson(route('purchase-orders.copy-lines', $order));
        $response->assertOk();
        $response->assertJsonPath('order.name', $order->name);
        $response->assertJsonPath('order.pharmacy_supplier_id', $supplier->id);
        $response->assertJsonCount(1, 'lines');
        $response->assertJsonPath('lines.0.medicine_id', $medicine->id);
        $response->assertJsonPath('lines.0.potency_id', $potency->id);
        $response->assertJsonPath('lines.0.company_id', $company->id);
        $response->assertJsonPath('lines.0.packing_id', $packing->id);
        $response->assertJsonPath('lines.0.group_id', $group->id);
        $response->assertJsonPath('lines.0.rack_id', $rack->id);
        $response->assertJsonPath('lines.0.ordered_qty', 100);
        $response->assertJsonPath('lines.0.received_qty', 100);
    }

    public function test_supplier_invoice_form_loads_po_lines_on_select(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $this->get(route('supplier-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('loadPurchaseOrderLines', false)
            ->assertSee('purchaseOrderCopyLinesUrlTpl', false)
            ->assertSee('purchase-orders', false)
            ->assertSee('copy-lines', false);
    }
}
