<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Models\User;
use App\Support\PharmacyOffice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyOfficeMultiDbTest extends TestCase
{
    use DatabaseTransactions;

    public function test_main_office_is_enabled_by_default(): void
    {
        $main = PharmacyOffice::find('main');

        $this->assertNotNull($main);
        $this->assertTrue($main['is_main']);
        $this->assertTrue($main['enabled']);
        $this->assertSame('MAIN', $main['name']);
    }

    public function test_branch_office_stays_disabled_without_env_database(): void
    {
        $this->assertNull(PharmacyOffice::find('branch'));
        $this->assertCount(1, PharmacyOffice::all());
    }

    public function test_medicine_location_transfer_form_shows_from_and_to_location(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $this->actingAs($user);

        $this->get(route('stock.transfers.create'))
            ->assertOk()
            ->assertSee('Medicine Location Transfer')
            ->assertSee('From Location')
            ->assertSee('To Location')
            ->assertSee('MAIN')
            ->assertSee('Same office (rack transfer)')
            ->assertSee('Configure OFFICE_BRANCH_DB_DATABASE for another office DB');
    }

    public function test_main_user_stock_entries_show_office_filter(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $this->actingAs($user);

        $this->get(route('stock.entries.index'))
            ->assertOk()
            ->assertSee('Office / DB')
            ->assertSee('All offices (MAIN view)')
            ->assertSee('MAIN can view every office database');
    }

    public function test_transfer_accepts_uppercased_office_keys_from_middleware(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $rackA = PharmacyRack::query()->create(['name' => 'Office Rack A '.uniqid()]);
        $rackB = PharmacyRack::query()->create(['name' => 'Office Rack B '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Office Med '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rackA->id,
            'batch' => 'OB1',
            'stock' => 5,
            'hold_qty' => 0,
            'item_qty' => 5,
            'mrp' => 10,
            'line_uid' => (string) Str::uuid(),
            'stock_date' => now()->toDateString(),
        ]);

        $this->actingAs($user);

        // Simulate ForceUppercaseInput turning main → MAIN before the controller runs.
        $this->post(route('stock.transfers.store'), [
            'date' => now()->toDateString(),
            'from_office_key' => 'MAIN',
            'to_office_key' => 'MAIN',
            'from_rack_id' => $rackA->id,
            'to_rack_id' => $rackB->id,
            'action' => 'draft',
            'lines' => [[
                'is_select' => '1',
                'entry_stock_id' => $stock->id,
                'transfer_qty' => 1,
            ]],
        ])->assertSessionDoesntHaveErrors(['from_office_key', 'to_office_key']);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $this->assertSame('main', $transfer->from_office_key);
        $this->assertSame('main', $transfer->to_office_key);
    }
}
