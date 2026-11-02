<?php

namespace Tests\Feature;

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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductSearchScanQrTest extends TestCase
{
    use DatabaseTransactions;

    public function test_scan_qr_resolves_entry_stock_by_supplier_payload(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'QR Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'QR Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'QR Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'QR Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'QR Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $lineUid = (string) Str::uuid();

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'QR-BATCH-1',
            'mfd_date' => '01/2026',
            'exp_date' => now()->addYear()->toDateString(),
            'mrp' => 120,
            'unit_price' => 100,
            'stock' => 8,
            'hold_qty' => 0,
            'gst_percent' => 5,
            'hsn_code' => '3004',
            'line_uid' => $lineUid,
        ]);

        $response = $this->postJson(route('product-search.scan-qr'), [
            'qr_data' => 'SUPPLIER:'.$lineUid,
            'qty' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('stock.entry_stock_id', $stock->id)
            ->assertJsonPath('stock.medicine_id', $medicine->id)
            ->assertJsonPath('stock.potency_id', $potency->id)
            ->assertJsonPath('stock.company_id', $company->id)
            ->assertJsonPath('stock.packing_id', $packing->id)
            ->assertJsonPath('stock.batch', 'QR-BATCH-1')
            ->assertJsonPath('stock.qty', 2)
            ->assertJsonPath('stock.mrp', 120);
    }

    public function test_scan_qr_resolves_through_supplier_invoice_line_uid(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'QR Supplier '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'QR SI Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'QR SI Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'QR SI Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'QR SI Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'QR SI Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 100,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'SI-QR-1',
            'mrp' => 50,
            'qty' => 4,
            'received_qty' => 4,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'SI-QR-1',
            'mrp' => 50,
            'stock' => 4,
            'hold_qty' => 0,
            'gst_percent' => 5,
            'line_uid' => $lineUid,
        ]);

        $this->postJson(route('product-search.scan-qr'), [
            'qr_data' => 'SUPPLIER:'.$lineUid,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('stock.entry_stock_id', $stock->id)
            ->assertJsonPath('stock.qty', 1);
    }

    public function test_scan_qr_returns_not_found_for_unknown_code(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->postJson(route('product-search.scan-qr'), [
            'qr_data' => 'SUPPLIER:'.Str::uuid(),
        ])
            ->assertNotFound()
            ->assertJsonPath('status', 'error');
    }

    public function test_customer_invoice_form_exposes_scan_qr_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('customer-invoices.create'))
            ->assertOk()
            ->assertSee('js-open-qr-scan', false)
            ->assertSee('id="qr-scan-wizard"', false)
            ->assertSee('id="qr-scan-reader"', false)
            ->assertSee('id="qr-scan-start-camera"', false)
            ->assertSee('Start Camera')
            ->assertSee('id="qr-scan-input"', false)
            ->assertSee('id="qr-scan-add"', false)
            ->assertSee('startQrCamera', false)
            ->assertSee('html5-qrcode', false)
            ->assertDontSee('Coming soon');
    }
}
