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
    public function test_print_html_matches_athurasramam_purchase_order_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'PO Print Supplier '.uniqid()]);
        $suffix = uniqid('po-print-', true);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'PO Print Med '.$suffix,
            'can_be_purchased' => true,
        ]);
        $packing = PharmacyPacking::query()->create(['name' => 'PO Print Pack '.$suffix]);
        $potency = PharmacyPotency::query()->create(['name' => 'PO Print Pot '.$suffix]);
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

        $response = $this->get(route('purchase-orders.print-pdf', ['purchase_order' => $order, 'html' => 1]));
        $response->assertOk();
        $response->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $response->assertSee('PURCHASE ORDER', false);
        $response->assertSee('(Goods and services tax invoice rule)', false);
        $response->assertSee('Supplier:');
        $response->assertSee($supplier->name);
        $response->assertSee('Order No :');
        $response->assertSee($order->name);
        $response->assertSee('Date :');
        $response->assertSee('30/10/26', false);
        $response->assertSee('Medicine');
        $response->assertSee('Packing');
        $response->assertSee('Potency');
        $response->assertSee('New Order');
        $response->assertSee(strtoupper($medicine->name));
        $response->assertSee(strtoupper($packing->name));
        $response->assertSee(strtoupper($potency->name));
        $response->assertSee('1,000.00');
        $response->assertSee('BANK DETAILS');
        $response->assertSee('Federal Bank 19520200000244');
        $response->assertSee('Google Pay No: 8086304533');
        $response->assertSee('athurasramammedicals@gmail.com');
        $response->assertDontSee('>Company</th>', false);
        $response->assertDontSee('>Group</th>', false);
        $response->assertDontSee('>Rack</th>', false);
    }

    public function test_print_pdf_returns_application_pdf(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'PO Pdf Supplier '.uniqid()]);
        $order = PurchaseOrder::query()->create([
            'name' => PurchaseOrder::nextName(),
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'state' => 'order',
        ]);

        $pdf = $this->get(route('purchase-orders.print-pdf', $order));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $pdf->assertHeader(
            'content-disposition',
            'inline; filename="Purchase Order Report - '.str_replace('/', '_', $order->name).'.pdf"'
        );
    }
}
