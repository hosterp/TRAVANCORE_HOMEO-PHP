<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class RackStockDetailsPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rack_stock_details_groups_rows_by_rack(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $rackA = PharmacyRack::query()->create(['name' => 'R1-'.uniqid()]);
        $rackB = PharmacyRack::query()->create(['name' => 'R2-'.uniqid()]);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Rack Group Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackA->id,
            'stock' => 10,
            'item_qty' => 12,
            'hold_qty' => 0,
            'mrp' => 25,
            'gst_percent' => 5,
            'batch' => 'RG-A',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(30)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackA->id,
            'stock' => 5,
            'item_qty' => 8,
            'hold_qty' => 0,
            'mrp' => 15,
            'gst_percent' => 12,
            'batch' => 'RG-A2',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->subDay()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackB->id,
            'stock' => 3,
            'item_qty' => 3,
            'hold_qty' => 0,
            'mrp' => 9,
            'gst_percent' => 5,
            'batch' => 'RG-B',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(200)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.rack-details'));
        $response->assertOk();
        $response->assertSee('Rack Stock Details');
        $response->assertSee('Expiring medicine');
        $response->assertSee('Expiring in 30 Days');
        $response->assertSee('Expiring in 210 Days');
        $response->assertSee('stock-expiry-legend-toolbar', false);
        $response->assertSee('rack-stock-page', false);
        $response->assertSee('rack-group-row', false);
        $response->assertSee($rackA->name.' (2)', false);
        $response->assertSee($rackB->name.' (1)', false);
        $response->assertSee($medicine->name);
        $response->assertSee('RG-A');
        $response->assertSee('20.00'); // item qty total for rack A
        $response->assertSee('15.00'); // stock total for rack A
        $response->assertSee('40.00'); // mrp total for rack A
        $response->assertSee('17.00'); // gst total for rack A
        $response->assertSee('data-rack-toggle', false);
    }

    public function test_rack_stock_details_can_filter_by_rack_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $rackKeep = PharmacyRack::query()->create(['name' => 'Keep-'.uniqid()]);
        $rackHide = PharmacyRack::query()->create(['name' => 'Hide-'.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Filter Rack Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackKeep->id,
            'stock' => 2,
            'item_qty' => 2,
            'batch' => 'KEEP-BATCH',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackHide->id,
            'stock' => 2,
            'item_qty' => 2,
            'batch' => 'HIDE-BATCH',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.rack-details', ['rack' => $rackKeep->name]));
        $response->assertOk();
        $response->assertSee('KEEP-BATCH');
        $response->assertDontSee('HIDE-BATCH');
        $response->assertSee($rackKeep->name.' (1)', false);
    }

    public function test_rack_stock_details_numeric_search_does_not_error(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $rack = PharmacyRack::query()->create(['name' => 'NumSearch-'.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Numeric Search Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rack->id,
            'stock' => 4,
            'item_qty' => 4,
            'batch' => 'NUM-12',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.rack-details', [
            'q' => (string) $stock->id,
            'rack' => '',
        ]));

        $response->assertOk();
        $response->assertSee('Rack Stock Details');
        $response->assertSee($medicine->name);
        $response->assertSee('NUM-12');
    }
}
