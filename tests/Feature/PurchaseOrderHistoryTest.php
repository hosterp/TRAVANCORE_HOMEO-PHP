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
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Tests\TestCase;

class PurchaseOrderHistoryTest extends TestCase
{
    public function test_purchase_history_lists_supplier_invoice_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        [$supplier, $medicine, $line] = $this->seedHistoryLine();

        $response = $this->getJson(route('purchase-orders.purchase-history', [
            'pharmacy_supplier_id' => $supplier->id,
        ]));

        $response->assertOk();
        $response->assertJsonPath('supplier.id', $supplier->id);
        $response->assertJsonFragment([
            'id' => $line->id,
            'medicine' => $medicine->name,
            'medicine_id' => $medicine->id,
        ]);
    }

    public function test_confirmed_order_can_add_line_from_history(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        [$supplier, $medicine, $line] = $this->seedHistoryLine();

        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'state' => 'order',
        ]);

        $response = $this->postJson(route('purchase-orders.lines.from-history', $order), [
            'supplier_invoice_line_id' => $line->id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('line.medicine', $medicine->name);
        $this->assertSame(1, $order->lines()->count());
        $this->assertSame($medicine->id, (int) $order->lines()->first()->medicine_id);
        $this->assertSame(25.0, (float) $order->lines()->first()->qty);
    }

    public function test_purchase_order_page_has_history_modal(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('id="po-history-open"', false)
            ->assertSee('Previous Purchase History')
            ->assertSee('id="po-history-modal"', false)
            ->assertSee('openHistoryModal', false)
            ->assertSee('addHistoryLine', false)
            ->assertSee('purchase-orders\\/purchase-history', false);
    }

    /**
     * @return array{0: PharmacySupplier, 1: PharmacyMedicine, 2: SupplierInvoiceLine}
     */
    private function seedHistoryLine(): array
    {
        $supplier = PharmacySupplier::query()->create(['name' => 'Hist Supplier '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Hist Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Hist Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Hist Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Hist Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Hist Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hist Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'HIST-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 250,
        ]);

        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'batch' => 'H1',
            'mrp' => 10,
            'ordered_qty' => 25,
            'received_qty' => 25,
            'qty' => 25,
            'u_price' => 10,
            'tax_percent' => 5,
        ]);

        return [$supplier, $medicine, $line];
    }
}
