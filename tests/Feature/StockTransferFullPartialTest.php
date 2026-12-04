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
            'mode' => 'rack',
            'from_rack_id' => $seed['rackA']->id,
        ]));

        $response->assertOk();
        $response->assertSee('Rack Stock Transfer');
        $response->assertSee('Draft → Ready → Done');
        $response->assertSee('Full Qty');
        $response->assertSee('Clear Qty');
        $response->assertSee('Select All');
        $response->assertSee('Transfer Qty');
        $response->assertSee('System Stock');
        $response->assertSee('Save Draft');
        $response->assertSee('Mark as Ready');
        $response->assertSee('Validate');
        $response->assertSee($seed['medicine']->name);
        $response->assertSee('name="action" value="transfer"', false);
        $response->assertSee('name="action" value="ready"', false);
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
        $show->assertSee('Done');
        $show->assertDontSee('>Validate</button>', false);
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
        $show->assertSee('Done');
    }

    public function test_transfer_qty_cannot_exceed_available_stock(): void
    {
        $seed = $this->seedTransferStock(10);
        $this->actingAs($seed['user']);
        $beforeCount = PharmacyStockTransfer::query()->count();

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
        $this->assertSame($beforeCount, PharmacyStockTransfer::query()->count());
    }

    public function test_draft_ready_validate_workflow_moves_stock_on_validate(): void
    {
        $seed = $this->seedTransferStock(30);
        $this->actingAs($seed['user']);

        $draftResponse = $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $seed['rackA']->id,
            'to_rack_id' => $seed['rackB']->id,
            'action' => 'draft',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $seed['stock']->id,
                    'transfer_qty' => 12,
                ],
            ],
        ]);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $draftResponse->assertRedirect(route('stock.transfers.show', $transfer));
        $this->assertSame('draft', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(30.0, $seed['stock']->fresh()->stock, 0.01);

        $readyResponse = $this->post(route('stock.transfers.mark-ready', $transfer));
        $readyResponse->assertRedirect(route('stock.transfers.show', $transfer));
        $this->assertSame('ready', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(30.0, $seed['stock']->fresh()->stock, 0.01);

        $editPage = $this->get(route('stock.transfers.edit', $transfer));
        $editPage->assertOk();
        $editPage->assertSee($transfer->name);
        $editPage->assertSee('Mark as Ready');

        $validateResponse = $this->post(route('stock.transfers.confirm', $transfer));
        $validateResponse->assertRedirect(route('stock.transfers.show', $transfer));
        $this->assertSame('done', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(18.0, $seed['stock']->fresh()->stock, 0.01);

        $dest = EntryStock::query()
            ->where('rack_id', $seed['rackB']->id)
            ->where('batch', $seed['stock']->batch)
            ->first();
        $this->assertNotNull($dest);
        $this->assertEqualsWithDelta(12.0, $dest->stock, 0.01);

        $this->get(route('stock.transfers.edit', $transfer))
            ->assertRedirect(route('stock.transfers.show', $transfer));
    }

    public function test_draft_transfer_can_be_cancelled_without_moving_stock(): void
    {
        $seed = $this->seedTransferStock(22);
        $this->actingAs($seed['user']);

        $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_rack_id' => $seed['rackA']->id,
            'to_rack_id' => $seed['rackB']->id,
            'action' => 'ready',
            'lines' => [
                [
                    'is_select' => '1',
                    'entry_stock_id' => $seed['stock']->id,
                    'transfer_qty' => 8,
                ],
            ],
        ]);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $this->assertSame('ready', $transfer->fresh()->state);

        $cancelResponse = $this->post(route('stock.transfers.cancel', $transfer));
        $cancelResponse->assertRedirect(route('stock.transfers.show', $transfer));
        $this->assertSame('cancelled', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(22.0, $seed['stock']->fresh()->stock, 0.01);

        $this->post(route('stock.transfers.confirm', $transfer))
            ->assertSessionHasErrors('state');
        $this->assertEqualsWithDelta(22.0, $seed['stock']->fresh()->stock, 0.01);
    }
}
