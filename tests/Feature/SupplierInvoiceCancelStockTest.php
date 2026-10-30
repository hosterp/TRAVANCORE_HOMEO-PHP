<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplierInvoiceCancelStockTest extends TestCase
{
    public function test_cancel_removes_stock_created_from_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Cancel Stock Supplier '.uniqid()])->id;

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Cancel Stock Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'posted',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 10,
            'u_price' => 10,
            'tax_percent' => 0,
            'grand_total' => 100,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'item_qty' => 10,
            'stock' => 10,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'mrp' => 10,
            'unit_price' => 10,
            'line_uid' => $lineUid,
        ]);

        $this->assertSame(1, EntryStock::query()->where('line_uid', $lineUid)->count());

        $response = $this->post(route('supplier-invoices.cancel', $invoice));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $invoice->fresh()->state);
        $this->assertSame(0, EntryStock::query()->where('line_uid', $lineUid)->count());
    }

    public function test_cancel_is_blocked_when_stock_already_sold_on_customer_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Cancel Used Supplier '.uniqid()])->id;

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Cancel Used Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'posted',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 10,
            'u_price' => 10,
            'tax_percent' => 0,
            'grand_total' => 100,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'item_qty' => 10,
            'stock' => 8,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'mrp' => 10,
            'unit_price' => 10,
            'line_uid' => $lineUid,
        ]);

        $customerInvoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $customerInvoice->lines()->create([
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'B1',
            'qty' => 2,
            'mrp' => 10,
            'unit_p' => 10,
            'unit_tp' => 10,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 20,
            'discount_percent' => 0,
        ]);

        $response = $this->from(route('supplier-invoices.show', $invoice))
            ->post(route('supplier-invoices.cancel', $invoice));

        $response->assertRedirect(route('supplier-invoices.show', $invoice));
        $response->assertSessionHasErrors('cancel');
        $this->assertSame('posted', $invoice->fresh()->state);
        $this->assertSame(1, EntryStock::query()->where('line_uid', $lineUid)->count());
    }
}
