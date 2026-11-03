<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class MedicineStockDetailsPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_medicine_stock_details_groups_rows_by_medicine(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $rack = PharmacyRack::query()->create(['name' => 'MedDet-'.uniqid()]);
        $medicineA = PharmacyMedicine::query()->create([
            'name' => 'TABACUM '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $medicineB = PharmacyMedicine::query()->create([
            'name' => 'ARNICA '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicineA->id,
            'rack_id' => $rack->id,
            'stock' => 10,
            'item_qty' => 12,
            'hold_qty' => 0,
            'mrp' => 25,
            'gst_percent' => 5,
            'batch' => 'MED-A1',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineA->id,
            'rack_id' => $rack->id,
            'stock' => 5,
            'item_qty' => 8,
            'hold_qty' => 0,
            'mrp' => 15,
            'gst_percent' => 12,
            'batch' => 'MED-A2',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineB->id,
            'rack_id' => $rack->id,
            'stock' => 3,
            'item_qty' => 3,
            'hold_qty' => 0,
            'mrp' => 9,
            'gst_percent' => 5,
            'batch' => 'MED-B1',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.medicine-details'));
        $response->assertOk();
        $response->assertSee('Medicine Stock Details');
        $response->assertSee('Color & Status Reference');
        $response->assertSee('Stock Date');
        $response->assertSee('medicine-stock-page', false);
        $response->assertSee('medicine-group-row', false);
        $response->assertSee($medicineA->name.' (2)', false);
        $response->assertSee($medicineB->name.' (1)', false);
        $response->assertSee('MED-A1');
        $response->assertSee('>Edit</a>', false);
        $response->assertSee(route('stock.entries.edit', EntryStock::query()->where('batch', 'MED-A1')->first()), false);
        $response->assertSee('20.00'); // item qty total for medicine A
        $response->assertSee('15.00'); // stock total for medicine A
        $response->assertSee('40.00'); // mrp total for medicine A
        $response->assertSee('17.00'); // gst total for medicine A
    }

    public function test_medicine_stock_details_can_filter_by_medicine(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $keep = PharmacyMedicine::query()->create([
            'name' => 'Keep Med '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $hide = PharmacyMedicine::query()->create([
            'name' => 'Hide Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $keep->id,
            'stock' => 2,
            'item_qty' => 2,
            'batch' => 'KEEP-MED-BATCH',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $hide->id,
            'stock' => 2,
            'item_qty' => 2,
            'batch' => 'HIDE-MED-BATCH',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.medicine-details', ['medicine_id' => $keep->id]));
        $response->assertOk();
        $response->assertSee('KEEP-MED-BATCH');
        $response->assertDontSee('HIDE-MED-BATCH');
        $response->assertSee($keep->name.' (1)', false);
    }
}
