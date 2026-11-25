<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PurchaseOrderTreeViewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_order_index_shows_odoo_tree_columns(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Tree PO Supplier '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Tree PO Co '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'company_id' => $company->id,
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-14',
            'state' => 'order',
        ]);

        $response = $this->get(route('purchase-orders.index'));

        $response->assertOk();
        $response->assertSee('Purchase Order');
        $response->assertDontSee('Color &amp; Status Reference', false);
        $response->assertSee('Reference');
        $response->assertSee('Supplier');
        $response->assertSee('Company');
        $response->assertSee('Date From');
        $response->assertSee('Date To');
        $response->assertSee('Status');
        $response->assertSee('SEARCH...', false);
        $response->assertSee('name="q"', false);
        $response->assertSee($order->name);
        $response->assertSee($supplier->name);
        $response->assertSee($company->name);
        $response->assertSee('Order');
        $response->assertSee(route('purchase-orders.create'), false);
        $response->assertSee(route('purchase-orders.show', $order), false);
        $response->assertDontSee('Stock Load');
    }

    public function test_purchase_order_tree_search_filters_by_reference_or_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $matchSupplier = PharmacySupplier::query()->create(['name' => 'Match Tree Supplier '.uniqid()]);
        $otherSupplier = PharmacySupplier::query()->create(['name' => 'Other Tree Supplier '.uniqid()]);
        $match = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $matchSupplier->id,
            'state' => 'draft',
        ]);
        $other = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $otherSupplier->id,
            'state' => 'order',
        ]);

        $response = $this->get(route('purchase-orders.index', ['q' => $matchSupplier->name]));

        $response->assertOk();
        $response->assertSee($match->name);
        $response->assertDontSee($other->name);
    }

    public function test_purchase_order_create_form_still_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('>Purchase Order</h1>', false)
            ->assertSee('Stock Load')
            ->assertSee('Create Order')
            ->assertSee('Previous Purchase History')
            ->assertSee('id="po-history-open"', false)
            ->assertSee('id="po-orders-add-line"', false)
            ->assertSee('appendManualOrderLine', false)
            ->assertSee('lineCombobox', false)
            ->assertSee('js-line-medicine', false)
            ->assertSee('js-line-potency', false)
            ->assertSee('js-line-packing', false)
            ->assertSee('invoice-master-combobox', false);
    }
}
