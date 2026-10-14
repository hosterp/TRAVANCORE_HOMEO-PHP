<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockTransferFullPartialTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array{user: User, medicine: PharmacyMedicine, rackA: PharmacyRack, rackB: PharmacyRack, stock: EntryStock}
     */
    private function seedTransferStock(float $stockQty = 40): array
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $group = PharmacyGroup::query()->create([
            'name' => 'ST Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'ST Med '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'ST Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'ST Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'ST Co '.uniqid()]);
        $rackA = PharmacyRack::query()->create(['name' => 'From-'.uniqid()]);
        $rackB = PharmacyRack::query()->create(['name' => 'To-'.uniqid()]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rackA->id,
            'stock' => $stockQty,
            'item_qty' => $stockQty,
            'hold_qty' => 0,
            'batch' => 'ST-BATCH-'.uniqid(),
            'mrp' => 100,
            'gst_percent' => 5,
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        return compact('user', 'medicine', 'rackA', 'rackB', 'stock');
    }

    public function test_create_form_exposes_full_and_partial_controls(): void
    {
        $seed = $this->seedTransferStock();
        $this->actingAs($seed['user']);

        $response = $this->get(route('stock.transfers.create', [
            'from_rack_id' => $seed['rackA']->id,
        ]));

        $response->assertOk();
        $response->assertSee('New Stock Transfer');
        $response->assertSee('Full Qty');
        $response->assertSee('Clear Qty');
        $response->assertSee('Select All');
        $response->assertSee('Transfer Qty');
        $response->assertSee('System Stock');
        $response->assertSee($seed['medicine']->name);
        $response->assertSee('name="action" value="transfer"', false);
        $response->assertSee('name="action" value="draft"', false);
    }

    public function test_partial_transfer_moves_only_requested_qty(): void
    {
        $seed = $this->seedTransferStock(40);
        $this->actingAs($seed['user']);

        $response = $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $seed['rackA']->id,
            'to_rack_id' => $seed['rackB']->id,
            'action' => 'transfer',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $seed['stock']->id,
                    'transfer_qty' => 15,
                ],
            ],
        ]);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $response->assertRedirect(route('stock.transfers.show', $transfer));

        $this->assertSame('done', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(25.0, $seed['stock']->fresh()->stock, 0.01);

        $dest = EntryStock::query()
            ->where('rack_id', $seed['rackB']->id)
            ->where('batch', $seed['stock']->batch)
            ->first();
        $this->assertNotNull($dest);
        $this->assertEqualsWithDelta(15.0, $dest->stock, 0.01);

        $show = $this->get(route('stock.transfers.show', $transfer));
        $show->assertOk();
        $show->assertSee('Partial');
        $show->assertSee('Transferred');
    }

    public function test_full_transfer_moves_all_available_qty(): void
    {
        $seed = $this->seedTransferStock(18);
        $this->actingAs($seed['user']);

        $response = $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $seed['rackA']->id,
            'to_rack_id' => $seed['rackB']->id,
            'action' => 'transfer',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $seed['stock']->id,
                    'transfer_qty' => 18,
                ],
            ],
        ]);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $response->assertRedirect(route('stock.transfers.show', $transfer));

        $this->assertSame('done', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(0.0, $seed['stock']->fresh()->stock, 0.01);

        $dest = EntryStock::query()
            ->where('rack_id', $seed['rackB']->id)
            ->where('batch', $seed['stock']->batch)
            ->first();
        $this->assertNotNull($dest);
        $this->assertEqualsWithDelta(18.0, $dest->stock, 0.01);

        $show = $this->get(route('stock.transfers.show', $transfer));
        $show->assertOk();
        $show->assertSee('Full');
    }

    public function test_transfer_qty_cannot_exceed_available_stock(): void
    {
        $seed = $this->seedTransferStock(10);
        $this->actingAs($seed['user']);

        $response = $this->from(route('stock.transfers.create', [
            'from_rack_id' => $seed['rackA']->id,
        ]))->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $seed['rackA']->id,
            'to_rack_id' => $seed['rackB']->id,
            'action' => 'transfer',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $seed['stock']->id,
                    'transfer_qty' => 25,
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertEqualsWithDelta(10.0, $seed['stock']->fresh()->stock, 0.01);
        $this->assertSame(0, PharmacyStockTransfer::query()->count());
    }
}
