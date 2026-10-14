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
}
