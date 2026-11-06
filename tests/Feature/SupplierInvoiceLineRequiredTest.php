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

        // Medicine with no master group / Group Link so Group stays required.
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'SI Req Med '.uniqid(),
            'pharmacy_group_id' => null,
            'can_be_purchased' => true,
            'can_be_sold' => true,
            'is_available' => true,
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
                        'medicine_id' => $medicine->id,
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
            'lines.0.mrp',
            'lines.0.received_qty',
        ]);
        $response->assertSessionDoesntHaveErrors(['lines.0.group_id']);
        $this->assertSame(0, $invoice->fresh()->lines()->count());
    }

    public function test_product_potency_company_and_pack_are_required_on_started_lines(): void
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
                'supplier_invoice_no' => 'LINE-REQ-2',
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'bill_discount' => 0,
                'lines' => [
                    0 => [
                        'medicine_id' => '',
                        'medicine_name' => 'Typed Only Name',
                        'potency_id' => '',
                        'company_id' => '',
                        'packing_id' => '',
                        'group_id' => '',
                        'mrp' => 50,
                        'received_qty' => 2,
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors([
            'lines.0.medicine_id',
            'lines.0.potency_id',
            'lines.0.company_id',
            'lines.0.packing_id',
        ]);
        $response->assertSessionDoesntHaveErrors(['lines.0.group_id']);
        $this->assertSame(0, $invoice->fresh()->lines()->count());
    }

    public function test_empty_lines_still_require_product_potency_company_and_pack(): void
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
                'supplier_invoice_no' => 'LINE-REQ-EMPTY',
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'bill_discount' => 0,
                'lines' => [
                    0 => [
                        'medicine_id' => '',
                        'potency_id' => '',
                        'company_id' => '',
                        'packing_id' => '',
                        'mrp' => '',
                        'received_qty' => '',
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors([
            'lines.0.medicine_id',
            'lines.0.potency_id',
            'lines.0.company_id',
            'lines.0.packing_id',
        ]);
        $this->assertSame(0, $invoice->fresh()->lines()->count());
    }

    /**
     * @return array{medicine_id:int,potency_id:int,company_id:int,packing_id:int,group_id:int}
     */
    private function lineMasterIds(): array
    {
        $groupId = PharmacyGroup::query()->value('id')
            ?? PharmacyGroup::query()->create([
                'name' => 'SI Test Group '.uniqid(),
                'tax' => 5,
                'type' => 'medicine',
            ])->id;

        return [
            'medicine_id' => PharmacyMedicine::query()->value('id')
                ?? PharmacyMedicine::query()->create([
                    'name' => 'SI Test Med '.uniqid(),
                    'is_available' => true,
                    'can_be_sold' => true,
                    'can_be_purchased' => true,
                ])->id,
            'potency_id' => PharmacyPotency::query()->value('id')
                ?? PharmacyPotency::query()->create(['name' => 'SI Test Pot '.uniqid()])->id,
            'company_id' => PharmacyCompany::query()->value('id')
                ?? PharmacyCompany::query()->create(['name' => 'SI Test Co '.uniqid()])->id,
            'packing_id' => PharmacyPacking::query()->value('id')
                ?? PharmacyPacking::query()->create(['name' => 'SI Test Pack '.uniqid()])->id,
            'group_id' => $groupId,
        ];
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

        $masters = $this->lineMasterIds();

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'LINE-OK-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'lines' => [
                0 => array_merge($masters, [
                    'mrp' => 100,
                    'received_qty' => 10,
                    'ordered_qty' => 10,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ]),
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

    public function test_mfd_and_exp_accept_four_digit_month_year_input(): void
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

        $masters = $this->lineMasterIds();

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'LINE-DATE-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'lines' => [
                0 => array_merge($masters, [
                    'mfd' => '1222',
                    'exp' => '0625',
                    'mrp' => 100,
                    'received_qty' => 10,
                    'ordered_qty' => 10,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ]),
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasNoErrors();

        $line = $invoice->fresh()->lines()->first();
        $this->assertNotNull($line);
        $this->assertSame('12/2022', $line->mfd);
        $this->assertSame('2025-06-30', optional($line->exp)->toDateString());

        $edit = $this->get(route('supplier-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('value="12/2022"', false);
        $edit->assertSee('value="06/2025"', false);
    }
}
