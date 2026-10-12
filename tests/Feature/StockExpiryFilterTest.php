<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockExpiryFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_date_range_filter_returns_matching_batches(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Expiry Range Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 20,
            'item_qty' => 20,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-RANGE',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(20)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 20,
            'item_qty' => 20,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-OUTSIDE',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(90)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.expiry', [
            'from' => now()->toDateString(),
            'to' => now()->addDays(40)->toDateString(),
            'filter_type' => '',
        ]));

        $response->assertOk();
        $response->assertSee('EXP-RANGE');
        $response->assertDontSee('EXP-OUTSIDE');
    }

    public function test_low_stock_filter_returns_batches_below_threshold(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Expiry Low Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-LOW',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 80,
            'item_qty' => 80,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-HIGH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.expiry', [
            'from' => now()->toDateString(),
            'to' => now()->addDays(40)->toDateString(),
            'filter_type' => 'low',
        ]));

        $response->assertOk();
        $response->assertSee('EXP-LOW');
        $response->assertDontSee('EXP-HIGH');
        $response->assertSee('value="low" selected', false);
    }

    public function test_next_40_days_filter_ignores_far_expiry(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Expiry 40 Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-SOON',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(15)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 10,
            'item_qty' => 10,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXP-FAR',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(100)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.expiry', ['filter_type' => '40']));

        $response->assertOk();
        $response->assertSee('EXP-SOON');
        $response->assertDontSee('EXP-FAR');
    }
}
