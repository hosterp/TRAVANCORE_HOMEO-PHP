<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\User;
use Tests\TestCase;

class PurchaseOrderPrintTest extends TestCase
{
    public function test_print_pdf_matches_athurasramam_purchase_order_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'PO Print Supplier '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'TAMUS COMMUNIS',
            'can_be_purchased' => true,
        ]);
        $packing = PharmacyPacking::query()->create(['name' => '100GM']);
        $potency = PharmacyPotency::query()->create(['name' => '0/10']);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => '2026-10-30',
            'date_to' => '2026-10-30',
            'state' => 'order',
        ]);
        PurchaseOrderLine::query()->create([
            'purchase_order_id' => $order->id,
            'medicine_id' => $medicine->id,
            'packing_id' => $packing->id,
            'potency_id' => $potency->id,
            'qty' => 1000,
        ]);

        $response = $this->get(route('purchase-orders.print-pdf', $order));
        $response->assertOk();
        $response->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $response->assertSee('PURCHASE ORDER', false);
        $response->assertSee('(Goods and services tax invoice rule)', false);
        $response->assertSee('Supplier:');
        $response->assertSee($supplier->name);
        $response->assertSee('Order No:');
        $response->assertSee($order->name);
        $response->assertSee('Date:');
        $response->assertSee('30/10/26', false);
        $response->assertSee('>SL No</th>', false);
        $response->assertSee('>Medicine</th>', false);
        $response->assertSee('>Packing</th>', false);
        $response->assertSee('>Potency</th>', false);
        $response->assertSee('>New Order</th>', false);
        $response->assertSee('TAMUS COMMUNIS');
        $response->assertSee('100GM');
        $response->assertSee('0/10');
        $response->assertSee('1,000.00');
        $response->assertSee('BANK DETAILS');
        $response->assertSee('Federal Bank 19520200000244');
        $response->assertSee('Google Pay No: 8086304533');
        $response->assertSee('athurasramammedicals@gmail.com');
        $response->assertDontSee('>Company</th>', false);
        $response->assertDontSee('>Group</th>', false);
        $response->assertDontSee('>Rack</th>', false);
    }
}
