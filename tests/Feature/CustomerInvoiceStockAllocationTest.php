<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceStockAllocationTest extends TestCase
{
    use DatabaseTransactions;

    private function staffUser(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        if (! $user->staff_password) {
            $user->forceFill(['staff_password' => Hash::make('staff123')])->save();
        }

        return $user;
    }

    public function test_saving_qty_reduces_stock_and_deleting_line_restores_it(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Alloc Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Alloc Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Alloc Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Alloc Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Alloc Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 50,
            'batch' => 'ALLOC-1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $linePayload = [
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'ALLOC-1',
            'qty' => 1,
            'mrp' => 50,
            'discount_percent' => 0,
            'tax_percent' => 0,
        ];

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [$linePayload],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertSame(9.0, (float) $stock->fresh()->stock);

        // Delete the line by saving with no product lines — qty returns to stock.
        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertSame(10.0, (float) $stock->fresh()->stock);
        $fresh = $invoice->fresh('lines');
        $this->assertCount(0, $fresh->lines);
        // Header totals must not stay behind after lines were wiped.
        $this->assertSame(0.0, (float) $fresh->total);
        $this->assertSame(0.0, (float) $fresh->subtotal);
        $this->assertSame(0.0, (float) $fresh->tax_total);
    }

    public function test_recalculate_ignores_stale_lines_relation_after_delete(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'expense' => 0,
            'total' => 500,
            'subtotal' => 475,
            'tax_total' => 25,
        ]);

        $invoice->lines()->create([
            'qty' => 1,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'unit_p' => 100,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 100,
        ]);

        $invoice->load('lines');
        $this->assertCount(1, $invoice->lines);

        $invoice->lines()->delete();
        // Relation still holds the deleted model in memory — classic save bug.
        $this->assertCount(1, $invoice->lines);
        $this->assertSame(0, $invoice->lines()->count());

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice);

        $this->assertCount(0, $recalculated->lines);
        $this->assertSame(0.0, (float) $recalculated->total);
        $this->assertSame(0.0, (float) $recalculated->subtotal);
        $this->assertSame(0.0, (float) $recalculated->tax_total);
    }

    public function test_saving_with_entry_stock_id_only_reduces_stock(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Pick Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Pick Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Pick Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Pick Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Pick Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 101,
            'item_qty' => 101,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => '586DSFD',
            'gst_percent' => 5,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        // Mimic stock-wizard pick: entry_stock_id + qty, selects left empty.
        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'entry_stock_id' => $stock->id,
                'medicine_id' => '',
                'potency_id' => '',
                'company_id' => '',
                'packing_id' => '',
                'group_id' => '',
                'qty' => 1,
                'mrp' => '',
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertSame(100.0, (float) $stock->fresh()->stock);
        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($medicine->id, (int) $line->medicine_id);
        $this->assertSame($stock->id, (int) $line->entry_stock_id);
        $this->assertSame(1.0, (float) $line->qty);
    }

    public function test_stock_pick_without_group_seeds_group_from_medicine(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Seed Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Seed Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Seed Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Seed Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Seed Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => null,
            'stock' => 20,
            'item_qty' => 20,
            'hold_qty' => 0,
            'mrp' => 15,
            'batch' => 'SEED-1',
            'gst_percent' => 5,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'entry_stock_id' => $stock->id,
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => '',
                'mfg' => '1222',
                'exp' => '12/2025',
                'qty' => 2,
                'mrp' => 15,
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertSame('12/2022', $line->mfg);
        $this->assertSame('2025-12-31', optional($line->exp)->toDateString());
        $this->assertSame(18.0, (float) $stock->fresh()->stock);
    }

    public function test_discard_draft_invoice_returns_stock_qty(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Discard Draft Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 0,
            'mrp' => 20,
            'batch' => 'DD1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $invoice->lines()->create([
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'DD1',
            'qty' => 2,
            'mrp' => 20,
            'unit_p' => 20,
            'unit_tp' => 20,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 40,
            'discount_percent' => 0,
        ]);

        app(CustomerInvoiceService::class)
            ->allocateStockForInvoice($invoice->fresh('lines'));
        $this->assertSame(3.0, (float) $stock->fresh()->stock);

        $this->postJson(route('customer-invoices.discard', $invoice), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('customer_invoices', ['id' => $invoice->id]);
        $this->assertSame(5.0, (float) $stock->fresh()->stock);
    }

    public function test_cancel_draft_invoice_returns_stock_qty(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Cancel Draft Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 0,
            'mrp' => 20,
            'batch' => 'CD1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $invoice->lines()->create([
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'CD1',
            'qty' => 2,
            'mrp' => 20,
            'unit_p' => 20,
            'unit_tp' => 20,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 40,
            'discount_percent' => 0,
        ]);

        app(CustomerInvoiceService::class)
            ->allocateStockForInvoice($invoice->fresh('lines'));
        $this->assertSame(3.0, (float) $stock->fresh()->stock);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('customer-invoices.index'));

        $this->assertSame('cancelled', $invoice->fresh()->state);
        $this->assertSame(5.0, (float) $stock->fresh()->stock);
    }
}
