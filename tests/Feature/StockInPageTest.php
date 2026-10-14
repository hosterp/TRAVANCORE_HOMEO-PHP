<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockIn;
use App\Models\PharmacyStockLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StockInPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_stock_in_menu_opens_odoo_style_form_and_can_stock_in(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $location = PharmacyStockLocation::query()->firstOrCreate(['name' => 'MAIN']);
        $rack = PharmacyRack::query()->create(['name' => 'SIN-RACK-'.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'SIN Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
        ]);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Stock In');
        $home->assertSee(route('stock.stock-ins.index'), false);

        $index = $this->get(route('stock.stock-ins.index'));
        $index->assertOk();
        $index->assertSee('Stock In');
        $index->assertSee(route('stock.stock-ins.create'), false);

        $create = $this->get(route('stock.stock-ins.create'));
        $create->assertOk();
        $create->assertSee('Location');
        $create->assertSee('Remarks');
        $create->assertSee('Medicines');
        $create->assertSee('Add a line');
        $create->assertSee('Stock In');
        $create->assertSee('Draft');
        $create->assertSee('Stocked In');

        $response = $this->post(route('stock.stock-ins.store'), [
            'date' => now()->toDateString(),
            'stock_location_id' => $location->id,
            'remarks' => 'Opening stock',
            'action' => 'stock_in',
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'rack_id' => $rack->id,
                    'batch' => 'SIN-BATCH-1',
                    'qty' => 25,
                    'mrp' => 120,
                    'mfd_date' => '1/12/2022',
                    'exp_date' => now()->addYear()->toDateString(),
                    'hsn_code' => '3004',
                    'gst_percent' => 5,
                ],
            ],
        ]);

        $stockIn = PharmacyStockIn::query()->latest('id')->first();
        $this->assertNotNull($stockIn);
        $response->assertRedirect(route('stock.stock-ins.show', $stockIn));

        $this->assertSame('stocked_in', $stockIn->fresh()->state);
        $this->assertStringStartsWith('SIN/', (string) $stockIn->name);
        $this->assertSame(1, $stockIn->lines()->count());

        $entry = EntryStock::query()
            ->where('medicine_id', $medicine->id)
            ->where('batch', 'SIN-BATCH-1')
            ->first();
        $this->assertNotNull($entry);
        $this->assertEqualsWithDelta(25.0, (float) $entry->stock, 0.01);
        $this->assertEqualsWithDelta(25.0, (float) $entry->item_qty, 0.01);
        $this->assertSame($rack->id, $entry->rack_id);

        $show = $this->get(route('stock.stock-ins.show', $stockIn));
        $show->assertOk();
        $show->assertSee($medicine->name);
        $show->assertSee('SIN-BATCH-1');
        $show->assertSee('Stocked In');
    }
}
