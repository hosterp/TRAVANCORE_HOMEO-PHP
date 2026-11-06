<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplierInvoiceMasterNameSnapshotTest extends TestCase
{
    public function test_saving_line_stores_master_name_snapshots(): void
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

        $masters = $this->createLineMasters('Snap');

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'SNAP-OK-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'lines' => [
                0 => [
                    'line_uid' => (string) Str::uuid(),
                    'medicine_id' => $masters['medicine']->id,
                    'potency_id' => $masters['potency']->id,
                    'company_id' => $masters['company']->id,
                    'packing_id' => $masters['packing']->id,
                    'group_id' => $masters['group']->id,
                    'mrp' => 100,
                    'received_qty' => 5,
                    'ordered_qty' => 5,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ],
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasNoErrors();

        $line = $invoice->fresh()->lines()->first();
        $this->assertNotNull($line);
        $this->assertSame($masters['medicine']->name, $line->medicine_name);
        $this->assertSame($masters['potency']->name, $line->potency_name);
        $this->assertSame($masters['company']->name, $line->company_name);
        $this->assertSame($masters['packing']->name, $line->packing_name);
        $this->assertSame($masters['group']->name, $line->group_name);
    }

    public function test_deleted_medicine_still_shows_product_name_on_edit_and_show(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->firstOrFail();
        $masters = $this->createLineMasters('Keep');
        $medicineName = $masters['medicine']->name;
        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'SNAP-KEEP-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $masters['medicine']->id,
            'medicine_name' => $medicineName,
            'potency_id' => $masters['potency']->id,
            'potency_name' => $masters['potency']->name,
            'company_id' => $masters['company']->id,
            'company_name' => $masters['company']->name,
            'packing_id' => $masters['packing']->id,
            'packing_name' => $masters['packing']->name,
            'group_id' => $masters['group']->id,
            'group_name' => $masters['group']->name,
            'mrp' => 50,
            'received_qty' => 2,
            'qty' => 2,
            'u_price' => 50,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        $masters['medicine']->delete();

        $line = $invoice->fresh()->lines()->first();
        $this->assertNotNull($line);
        $this->assertNull($line->medicine_id);
        $this->assertSame($medicineName, $line->medicine_name);
        $this->assertSame($medicineName, $line->displayMedicineName());

        $edit = $this->get(route('supplier-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee($medicineName, false);
        $edit->assertSee('name="lines[0][medicine_name]"', false);
        $edit->assertSee('value="'.$medicineName.'"', false);

        $show = $this->get(route('supplier-invoices.show', $invoice));
        // Draft/open invoices reuse the edit form layout.
        $show->assertOk();
        $show->assertSee($medicineName, false);
    }

    public function test_re_saving_after_medicine_delete_keeps_product_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->firstOrFail();
        $masters = $this->createLineMasters('Resave');
        $medicineName = $masters['medicine']->name;
        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'SNAP-RESAVE-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $masters['medicine']->id,
            'medicine_name' => $medicineName,
            'potency_id' => $masters['potency']->id,
            'potency_name' => $masters['potency']->name,
            'company_id' => $masters['company']->id,
            'company_name' => $masters['company']->name,
            'packing_id' => $masters['packing']->id,
            'packing_name' => $masters['packing']->name,
            'group_id' => $masters['group']->id,
            'group_name' => $masters['group']->name,
            'mrp' => 75,
            'received_qty' => 3,
            'qty' => 3,
            'u_price' => 75,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        $masters['medicine']->delete();

        // Same as customer invoice: product must be a real master id — typed/orphaned
        // name alone is not enough to save the line after the medicine was deleted.
        $response = $this->from(route('supplier-invoices.edit', $invoice))->put(
            route('supplier-invoices.update', $invoice),
            [
                'pharmacy_supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'SNAP-RESAVE-1',
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'bill_discount' => 0,
                'lines' => [
                    0 => [
                        'line_uid' => $lineUid,
                        'medicine_id' => '',
                        'medicine_name' => $medicineName,
                        'potency_id' => $masters['potency']->id,
                        'company_id' => $masters['company']->id,
                        'packing_id' => $masters['packing']->id,
                        'group_id' => $masters['group']->id,
                        'mrp' => 75,
                        'received_qty' => 3,
                        'ordered_qty' => 3,
                        'free_qty' => 0,
                        'discount_percent' => 0,
                        'tax_percent' => 5,
                        'u_price' => 75,
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['lines.0.medicine_id']);
        $this->assertSame(1, $invoice->fresh()->lines()->count());
        $this->assertSame($medicineName, $invoice->fresh()->lines()->first()->medicine_name);
    }

    /**
     * @return array{
     *     medicine: PharmacyMedicine,
     *     potency: PharmacyPotency,
     *     company: PharmacyCompany,
     *     packing: PharmacyPacking,
     *     group: PharmacyGroup
     * }
     */
    private function createLineMasters(string $prefix): array
    {
        $suffix = uniqid();

        return [
            'group' => PharmacyGroup::query()->create([
                'name' => "{$prefix} Group {$suffix}",
                'tax' => 5,
                'type' => 'medicine',
            ]),
            'medicine' => PharmacyMedicine::query()->create([
                'name' => "{$prefix} Med {$suffix}",
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
            ]),
            'potency' => PharmacyPotency::query()->create(['name' => "{$prefix} Pot {$suffix}"]),
            'company' => PharmacyCompany::query()->create(['name' => "{$prefix} Co {$suffix}"]),
            'packing' => PharmacyPacking::query()->create(['name' => "{$prefix} Pack {$suffix}"]),
        ];
    }
}
