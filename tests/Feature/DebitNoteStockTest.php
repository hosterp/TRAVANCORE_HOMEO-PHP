<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DebitNoteStockTest extends TestCase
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

    private function masters(): array
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'DN Stock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN Stock Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN Stock Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN Stock Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'DN Stock Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        return compact('group', 'potency', 'packing', 'company', 'medicine');
    }

    private function header(PharmacySupplier $supplier): array
    {
        return [
            'pharmacy_supplier_id' => $supplier->id,
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
        ];
    }

    private function line(array $m, EntryStock $stock, float $qty): array
    {
        return [
            'medicine_id' => $m['medicine']->id,
            'potency_id' => $m['potency']->id,
            'company_id' => $m['company']->id,
            'packing_id' => $m['packing']->id,
            'group_id' => $m['group']->id,
            'entry_stock_id' => $stock->id,
            'qty' => $qty,
            'received_qty' => $qty,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 0,
        ];
    }

    public function test_debit_note_save_deducts_stock_once(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $m = $this->masters();
        $supplier = PharmacySupplier::query()->create(['name' => 'DN Stock Supplier '.uniqid()]);
        $stock = EntryStock::query()->create(array_merge([
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'DN-STOCK-1',
        ], $this->stockIds($m)));

        $this->post(route('debit-notes.store'), array_merge($this->header($supplier), [
            'lines' => [$this->line($m, $stock, 2)],
        ]))->assertRedirect();

        $this->assertSame(8.0, (float) $stock->fresh()->stock);
    }

    public function test_debit_note_edit_resyncs_stock(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $m = $this->masters();
        $supplier = PharmacySupplier::query()->create(['name' => 'DN Resync Supplier '.uniqid()]);
        $stock = EntryStock::query()->create(array_merge([
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'DN-RESYNC-1',
        ], $this->stockIds($m)));

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'pharmacy_supplier_id' => $supplier->id,
        ]);

        $this->put(route('debit-notes.update', $invoice), array_merge($this->header($supplier), [
            'lines' => [$this->line($m, $stock, 2)],
        ]))->assertRedirect(route('debit-notes.edit', $invoice));

        $this->assertSame(8.0, (float) $stock->fresh()->stock);

        // Reduce the returned qty on edit: previous 2 is released, then 1 is deducted.
        $this->put(route('debit-notes.update', $invoice), array_merge($this->header($supplier), [
            'lines' => [$this->line($m, $stock, 1)],
        ]))->assertRedirect(route('debit-notes.edit', $invoice));

        $this->assertSame(9.0, (float) $stock->fresh()->stock);
    }

    public function test_debit_note_insufficient_stock_is_rejected(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $m = $this->masters();
        $supplier = PharmacySupplier::query()->create(['name' => 'DN Insufficient Supplier '.uniqid()]);
        $stock = EntryStock::query()->create(array_merge([
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'DN-INSUFF-1',
        ], $this->stockIds($m)));

        $this->post(route('debit-notes.store'), array_merge($this->header($supplier), [
            'lines' => [$this->line($m, $stock, 12)],
        ]))->assertSessionHasErrors('stock');

        $this->assertSame(10.0, (float) $stock->fresh()->stock);
    }

    public function test_debit_note_cancel_restores_stock(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $m = $this->masters();
        $supplier = PharmacySupplier::query()->create(['name' => 'DN Cancel Supplier '.uniqid()]);
        $stock = EntryStock::query()->create(array_merge([
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 100,
            'batch' => 'DN-CANCEL-1',
        ], $this->stockIds($m)));

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'pharmacy_supplier_id' => $supplier->id,
        ]);

        $this->put(route('debit-notes.update', $invoice), array_merge($this->header($supplier), [
            'lines' => [$this->line($m, $stock, 2)],
        ]))->assertRedirect(route('debit-notes.edit', $invoice));

        $this->assertSame(8.0, (float) $stock->fresh()->stock);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('debit-notes.index'));

        $this->assertSame('cancelled', $invoice->fresh()->state);
        $this->assertSame(10.0, (float) $stock->fresh()->stock);
    }

    /**
     * @return array<string, int>
     */
    private function stockIds(array $m): array
    {
        return [
            'medicine_id' => $m['medicine']->id,
            'potency_id' => $m['potency']->id,
            'packing_id' => $m['packing']->id,
            'company_id' => $m['company']->id,
            'group_id' => $m['group']->id,
        ];
    }
}
