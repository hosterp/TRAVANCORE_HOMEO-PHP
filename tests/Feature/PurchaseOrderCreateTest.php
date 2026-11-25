<?php

namespace Tests\Feature;

use App\Models\EntryStock;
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
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseOrderCreateTest extends TestCase
{
    public function test_create_order_confirms_with_orders_tab_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'PO Supplier '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'PO Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'PO Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'PO Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'PO Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => '12-'.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'sulfar '.uniqid(),
            'can_be_purchased' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'stock' => 50,
            'item_qty' => 50,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'PO-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(90)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->post(route('purchase-orders.store'), [
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'order_qty' => [
                $stock->id => 100,
            ],
        ]);

        $purchaseOrder = PurchaseOrder::query()->latest('id')->first();
        $this->assertNotNull($purchaseOrder);
        $this->assertSame('order', $purchaseOrder->state);
        $this->assertMatchesRegularExpression('/^PO\/\d{4}$/', $purchaseOrder->name);
        $this->assertSame(1, $purchaseOrder->lines()->count());

        $response->assertRedirect(route('purchase-orders.show', $purchaseOrder));

        $show = $this->get(route('purchase-orders.show', $purchaseOrder));
        $show->assertOk();
        $show->assertSee('Purchase Order / '.$purchaseOrder->name, false);
        $show->assertSee('Purchase');
        $show->assertSee('Previous Purchase History');
        $show->assertSee('Print Excel');
        $show->assertSee('Print PDF');
        $show->assertSee('>Order</span>', false);
        $show->assertSee('po-status-pill is-active">Order', false);
        $show->assertSee($supplier->name);
        $show->assertSee($medicine->name);
        $show->assertSee($potency->name);
        $show->assertSee($packing->name);
        $show->assertSee($company->name);
        $show->assertSee($group->name);
        $show->assertSee($rack->name);
        $show->assertSee('100.00');
        $show->assertSee('>Medicine</th>', false);
        $show->assertSee('>Rack</th>', false);
        $show->assertSee('>New Order</th>', false);
        $show->assertSee('fa-trash', false);
    }

    public function test_purchase_marks_order_purchased(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Buy Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);
        PurchaseOrderLine::query()->create([
            'purchase_order_id' => $order->id,
            'qty' => 5,
        ]);

        $this->post(route('purchase-orders.purchase', $order))
            ->assertRedirect(route('purchase-orders.show', $order));

        $this->assertSame('purchased', $order->fresh()->state);

        $this->get(route('purchase-orders.show', $order))
            ->assertOk()
            ->assertSee('po-status-pill is-active">Purchased', false)
            ->assertDontSee('>Purchase</button>', false);
    }

    public function test_create_order_requires_supplier_and_qty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->from(route('purchase-orders.create'))
            ->post(route('purchase-orders.store'), [
                'order_qty' => [],
            ])
            ->assertSessionHasErrors(['pharmacy_supplier_id']);

        $supplier = PharmacySupplier::query()->create(['name' => 'Need Qty '.uniqid()]);
        $this->from(route('purchase-orders.create'))
            ->post(route('purchase-orders.store'), [
                'pharmacy_supplier_id' => $supplier->id,
                'order_qty' => [],
            ])
            ->assertSessionHasErrors(['order_qty']);
    }

    public function test_create_order_from_manual_product_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Manual PO Supplier '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Manual Med '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Manual Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Manual Pack '.uniqid()]);

        $response = $this->post(route('purchase-orders.store'), [
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'history_lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'packing_id' => $packing->id,
                    'qty' => 12.5,
                ],
            ],
        ]);

        $purchaseOrder = PurchaseOrder::query()->latest('id')->first();
        $this->assertNotNull($purchaseOrder);
        $response->assertRedirect(route('purchase-orders.show', $purchaseOrder));
        $this->assertSame(1, $purchaseOrder->lines()->count());
        $line = $purchaseOrder->lines()->first();
        $this->assertSame($medicine->id, (int) $line->medicine_id);
        $this->assertSame($potency->id, (int) $line->potency_id);
        $this->assertSame($packing->id, (int) $line->packing_id);
        $this->assertSame(12.5, (float) $line->qty);
    }

    public function test_confirmed_order_can_add_manual_product_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Add Line Supplier '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Add Line Med '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Add Line Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Add Line Pack '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);

        $response = $this->postJson(route('purchase-orders.lines.store', $order), [
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'qty' => 3,
        ]);

        $response->assertOk();
        $response->assertJsonPath('line.medicine', $medicine->name);
        $response->assertJsonPath('line.potency', $potency->name);
        $response->assertJsonPath('line.packing', $packing->name);
        $this->assertSame(1, $order->lines()->count());
        $this->assertSame(3.0, (float) $order->lines()->first()->qty);
    }

    public function test_stock_load_filters_by_supplier_posted_bills_only(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierA = PharmacySupplier::query()->create(['name' => 'Stock Load A '.uniqid()]);
        $supplierB = PharmacySupplier::query()->create(['name' => 'Stock Load B '.uniqid()]);
        $medicineA = PharmacyMedicine::query()->create([
            'name' => 'Stock Load Med A '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $medicineB = PharmacyMedicine::query()->create([
            'name' => 'Stock Load Med B '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $uidA = (string) Str::uuid();
        $uidB = (string) Str::uuid();
        $uidDraft = (string) Str::uuid();

        $invoiceA = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierA->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 100,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoiceA->id,
            'medicine_id' => $medicineA->id,
            'received_qty' => 10,
            'qty' => 10,
            'line_uid' => $uidA,
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineA->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'line_uid' => $uidA,
        ]);

        $invoiceB = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierB->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 50,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoiceB->id,
            'medicine_id' => $medicineB->id,
            'received_qty' => 5,
            'qty' => 5,
            'line_uid' => $uidB,
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineB->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'line_uid' => $uidB,
        ]);

        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierA->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'total' => 20,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $draft->id,
            'medicine_id' => $medicineA->id,
            'received_qty' => 2,
            'qty' => 2,
            'line_uid' => $uidDraft,
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineA->id,
            'stock' => 2,
            'item_qty' => 2,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'line_uid' => $uidDraft,
            'batch' => 'DRAFT-ONLY',
        ]);

        $withoutSupplier = $this->get(route('purchase-orders.create', [
            'tab' => 'stock',
            'load' => 1,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));
        $withoutSupplier->assertOk();
        $withoutSupplier->assertSee('Select a Supplier, then click Stock Load.');
        $withoutSupplier->assertDontSee($medicineA->name, false);
        $withoutSupplier->assertDontSee($medicineB->name, false);

        $loaded = $this->get(route('purchase-orders.create', [
            'tab' => 'stock',
            'load' => 1,
            'pharmacy_supplier_id' => $supplierA->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));
        $loaded->assertOk();
        $loaded->assertSee($medicineA->name, false);
        $loaded->assertDontSee($medicineB->name, false);
        $loaded->assertDontSee('DRAFT-ONLY', false);
        $loaded->assertSee('Select a Supplier before Stock Load.', false);
    }

    public function test_create_form_uses_editable_master_combobox_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('purchase-orders.create'));
        $response->assertOk();
        // FTC-210: PO filter masters are typeable comboboxes, not locked dropdowns.
        $response->assertSee('invoice-master-combobox', false);
        $response->assertSee('js-master-combobox-search', false);
        $response->assertSee('invoice-master-combobox.js', false);
        // Filter block: each field sits in a bordered label / value cell pair.
        $response->assertSee('<label for="po-supplier-search">Supplier</label>', false);
        $response->assertSee('<label for="po-medicine-search">Medicine</label>', false);
        $response->assertSee('<label for="po-date-from">Date From</label>', false);
        $response->assertSee('po-filter-label', false);
        $response->assertSee('po-filter-value', false);
        $response->assertSee('aria-label="Supplier"', false);
        $response->assertSee('aria-label="Date From"', false);
        $response->assertSee('id="po-supplier-search"', false);
        $response->assertSee('id="po-medicine-search"', false);
        $response->assertSee('id="po-potency-search"', false);
        $response->assertSee('id="po-company-search"', false);
        $response->assertSee('id="po-packing-search"', false);
        $response->assertSee('id="po-group-search"', false);
        $response->assertSee(route('masters.suppliers.quick-store'), false);
        $response->assertSee(route('masters.medicines.quick-store'), false);
        $response->assertSee('lineCombobox', false);
        $response->assertSee('class="invoice-master-select-sr"', false);
        // Backing selects must stay visually hidden (no native dropdown chrome).
        $response->assertSee('clip-path: inset(50%)', false);
        $response->assertSee('min-width: 0 !important', false);
        $response->assertSee('select:not(.invoice-master-select-sr)', false);
        $response->assertSee('Select a Supplier before Stock Load.', false);
        $response->assertSee('Select a Supplier, set filters, and click Stock Load.');
    }
}
