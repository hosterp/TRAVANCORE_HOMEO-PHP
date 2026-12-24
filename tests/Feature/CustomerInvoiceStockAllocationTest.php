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

    public function test_saving_qty_reduces_stock_and_cancel_restores_it(): void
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

        // A saved bill cannot be saved with zero items. The existing line is kept.
        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertRedirect(route('customer-invoices.edit', $invoice))
            ->assertSessionHasErrors('lines');

        $this->assertSame(
            'This save did not include any invoice items. The existing items were kept.',
            session('errors')->first('lines')
        );
        $this->assertSame(9.0, (float) $stock->fresh()->stock);
        $fresh = $invoice->fresh('lines');
        $this->assertCount(1, $fresh->lines);

        // Cancelling the bill returns the reserved qty to stock.
        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('customer-invoices.index'));

        $this->assertSame('cancelled', $invoice->fresh()->state);
        $this->assertSame(10.0, (float) $stock->fresh()->stock);
    }

    public function test_edit_form_exposes_saved_stock_allocations_for_the_stock_wizard(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Snapshot Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Snapshot Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Snapshot Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Snapshot Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Snapshot Medicine '.uniqid(),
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
            'batch' => 'SNAP-1',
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
                'medicine_id' => $medicine->id,
                'entry_stock_id' => $stock->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'batch' => 'SNAP-1',
                'qty' => 2,
                'mrp' => 50,
                'discount_percent' => 0,
                'tax_percent' => 0,
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        // Saved lines are already deducted in the database; the wizard receives this
        // snapshot so only unsaved qty is subtracted from the listed stock.
        $snapshot = app(CustomerInvoiceService::class)
            ->stockAllocationSnapshot($invoice->fresh('lines'));

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('data-saved-stock-allocations="'.e(json_encode($snapshot)).'"', false);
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

    public function test_stock_pick_without_group_is_rejected_as_group_required(): void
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
        ])->assertSessionHasErrors('lines.0.group_id');

        $this->assertStringContainsString(
            'Group is required.',
            (string) session('errors')->first('lines.0.group_id')
        );
        $this->assertCount(0, $invoice->fresh('lines')->lines);
        $this->assertSame(20.0, (float) $stock->fresh()->stock);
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

    public function test_delete_line_restocks_once_and_never_for_non_stock_lines(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Restock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Restock Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Restock Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Restock Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Restock Medicine '.uniqid(),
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
            'batch' => 'RESTOCK-1',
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
                'medicine_id' => $medicine->id,
                'entry_stock_id' => $stock->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'batch' => 'RESTOCK-1',
                'qty' => 3,
                'mrp' => 50,
                'discount_percent' => 0,
                'tax_percent' => 0,
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertSame(7.0, (float) $stock->fresh()->stock);
        $stockLine = $invoice->fresh('lines')->lines->firstOrFail();

        // Delete Line posts the row id in the background — qty goes back at once.
        $this->postJson(route('customer-invoices.lines.restock', $invoice), [
            'line_ids' => [$stockLine->id],
        ])->assertOk()->assertJson(['restored' => 1]);

        $this->assertSame(10.0, (float) $stock->fresh()->stock);
        $this->assertCount(0, $invoice->fresh('lines')->lines);
        $this->assertSame(0.0, (float) $invoice->fresh()->total);

        // Retry / second click on the same line must not restock it again.
        $this->postJson(route('customer-invoices.lines.restock', $invoice), [
            'line_ids' => [$stockLine->id],
        ])->assertOk()->assertJson(['restored' => 0]);

        $this->assertSame(10.0, (float) $stock->fresh()->stock);

        // A manual (non-stock) line is only removed: stock stays untouched.
        $manualLine = $invoice->lines()->create([
            'qty' => 1,
            'mrp' => 25,
            'unit_p' => 25,
            'tax_percent' => 0,
            'discount_percent' => 0,
            'total' => 25,
        ]);

        $this->postJson(route('customer-invoices.lines.restock', $invoice), [
            'line_ids' => [$manualLine->id],
        ])->assertOk()->assertJson(['restored' => 1]);

        $this->assertSame(10.0, (float) $stock->fresh()->stock);
        $this->assertCount(0, $invoice->fresh('lines')->lines);
    }
}
