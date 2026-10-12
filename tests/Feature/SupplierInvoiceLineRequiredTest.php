<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceLineRequiredTest extends TestCase
{
    public function test_started_line_requires_product_potency_company_pack_group_mrp_and_received_qty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->firstOrFail();
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))->put(
            route('supplier-invoices.update', $invoice),
            [
                'pharmacy_supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'LINE-REQ-1',
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'bill_discount' => 0,
                'lines' => [
                    0 => [
                        'medicine_id' => PharmacyMedicine::query()->value('id'),
                        'potency_id' => '',
                        'company_id' => '',
                        'packing_id' => '',
                        'group_id' => '',
                        'mrp' => '',
                        'received_qty' => '',
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors([
            'lines.0.potency_id',
            'lines.0.company_id',
            'lines.0.packing_id',
            'lines.0.group_id',
            'lines.0.mrp',
            'lines.0.received_qty',
        ]);
        $this->assertSame(0, $invoice->fresh()->lines()->count());
    }

    public function test_complete_required_line_fields_save_successfully(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->firstOrFail();
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'LINE-OK-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'lines' => [
                0 => [
                    'medicine_id' => PharmacyMedicine::query()->value('id'),
                    'potency_id' => PharmacyPotency::query()->value('id'),
                    'company_id' => PharmacyCompany::query()->value('id'),
                    'packing_id' => PharmacyPacking::query()->value('id'),
                    'group_id' => PharmacyGroup::query()->value('id'),
                    'mrp' => 100,
                    'received_qty' => 10,
                    'ordered_qty' => 10,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ],
                1 => [
                    'medicine_id' => '',
                    'received_qty' => '',
                ],
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasNoErrors();
        $this->assertSame(1, $invoice->fresh()->lines()->count());
    }
}
