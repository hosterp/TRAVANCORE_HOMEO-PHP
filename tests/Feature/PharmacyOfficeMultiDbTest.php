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
        config([
            'pharmacy_offices.offices.branch.enabled' => false,
            'pharmacy_offices.offices.store3.enabled' => false,
        ]);

        $this->assertNull(PharmacyOffice::find('branch'));
        $this->assertNull(PharmacyOffice::find('store3'));
        $this->assertCount(1, PharmacyOffice::all());
    }

    public function test_medicine_location_transfer_form_shows_from_and_to_location(): void
    {
        config([
            'pharmacy_offices.offices.branch.enabled' => false,
            'pharmacy_offices.offices.store3.enabled' => false,
        ]);

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $this->actingAs($user);

        $this->get(route('stock.transfers.create', ['mode' => 'office']))
            ->assertOk()
            ->assertSee('Medicine Location Transfer')
            ->assertSee('From Location')
            ->assertSee('To Location')
            ->assertSee('MAIN')
            ->assertSee('No other office is configured')
            ->assertSee('Configure another office database before transferring stock between offices');

        $this->get(route('stock.transfers.create', ['mode' => 'rack']))
            ->assertOk()
            ->assertSee('Rack Stock Transfer')
            ->assertSee('Same office (rack transfer)');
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
            'transfer_mode' => 'RACK',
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
        ])->assertSessionDoesntHaveErrors(['transfer_mode', 'from_office_key', 'to_office_key']);

        $transfer = PharmacyStockTransfer::query()->latest('id')->first();
        $this->assertNotNull($transfer);
        $this->assertSame('main', $transfer->from_office_key);
        $this->assertSame('main', $transfer->to_office_key);
    }

    public function test_store3_office_appears_as_transfer_target_when_enabled(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        config([
            'pharmacy_offices.offices.branch.enabled' => true,
            'pharmacy_offices.offices.branch.connection' => config('database.default'),
            'pharmacy_offices.offices.store3.enabled' => true,
            'pharmacy_offices.offices.store3.connection' => config('database.default'),
        ]);

        $this->actingAs($user);

        $targets = PharmacyOffice::transferTargetsFor($user, 'main');
        $this->assertTrue($targets->contains(fn (array $office): bool => $office['key'] === 'branch'));
        $this->assertTrue($targets->contains(fn (array $office): bool => $office['key'] === 'store3'));

        $this->get(route('stock.transfers.create', [
            'mode' => 'office',
            'from_office_key' => 'main',
            'to_office_key' => 'store3',
        ]))
            ->assertOk()
            ->assertSee('STORE3')
            ->assertSee('MAIN')
            ->assertDontSee('No other office is configured');
    }

    public function test_branch_user_office_transfer_lists_main_as_target(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'branch'])->save();

        config([
            'pharmacy_offices.default' => 'branch',
            'pharmacy_offices.offices.branch.enabled' => true,
            'pharmacy_offices.offices.branch.connection' => config('database.default'),
            'pharmacy_offices.offices.main.connection' => config('database.default'),
        ]);

        $this->actingAs($user);

        $targets = PharmacyOffice::transferTargetsFor($user, 'branch');
        $this->assertTrue($targets->contains(fn (array $office): bool => $office['key'] === 'main'));

        $this->get(route('stock.transfers.create', [
            'mode' => 'office',
            'from_office_key' => 'branch',
            'to_office_key' => 'main',
        ]))
            ->assertOk()
            ->assertSee('MAIN')
            ->assertSee('BRANCH')
            ->assertDontSee('No other office is configured');
    }

    public function test_office_transfer_lists_all_stock_when_from_rack_not_selected(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $rackA = PharmacyRack::query()->create(['name' => 'All List Rack A '.uniqid()]);
        $rackB = PharmacyRack::query()->create(['name' => 'All List Rack B '.uniqid()]);
        $medicineA = PharmacyMedicine::query()->create([
            'name' => 'All List Med A '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $medicineB = PharmacyMedicine::query()->create([
            'name' => 'All List Med B '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineA->id,
            'rack_id' => $rackA->id,
            'batch' => 'ALL-A',
            'stock' => 4,
            'hold_qty' => 0,
            'item_qty' => 4,
            'mrp' => 10,
            'line_uid' => (string) Str::uuid(),
            'stock_date' => now()->toDateString(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicineB->id,
            'rack_id' => $rackB->id,
            'batch' => 'ALL-B',
            'stock' => 6,
            'hold_qty' => 0,
            'item_qty' => 6,
            'mrp' => 12,
            'line_uid' => (string) Str::uuid(),
            'stock_date' => now()->toDateString(),
        ]);

        $this->actingAs($user);

        config([
            'pharmacy_offices.offices.branch.enabled' => true,
            'pharmacy_offices.offices.branch.connection' => config('database.default'),
        ]);

        $allRacks = $this->get(route('stock.transfers.create', [
            'mode' => 'office',
            'from_office_key' => 'main',
            'to_office_key' => 'branch',
        ]));
        $allRacks->assertOk();
        $allRacks->assertSee('All racks');
        $allRacks->assertSee($medicineA->name);
        $allRacks->assertSee($medicineB->name);

        $oneRack = $this->get(route('stock.transfers.create', [
            'mode' => 'office',
            'from_office_key' => 'main',
            'to_office_key' => 'branch',
            'from_rack_id' => $rackA->id,
        ]));
        $oneRack->assertOk();
        $oneRack->assertSee($medicineA->name);
        $oneRack->assertDontSee($medicineB->name);
    }

    public function test_office_transfer_mode_is_not_rejected_when_uppercased(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['office_key' => 'main'])->save();

        $rack = PharmacyRack::query()->create(['name' => 'Office Mode Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Office Mode Med '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'rack_id' => $rack->id,
            'batch' => 'OM1',
            'stock' => 5,
            'hold_qty' => 0,
            'item_qty' => 5,
            'mrp' => 10,
            'line_uid' => (string) Str::uuid(),
            'stock_date' => now()->toDateString(),
        ]);

        $this->actingAs($user);

        // Middleware used to uppercase transfer_mode to OFFICE, which failed Rule::in(['rack','office']).
        $response = $this->from(route('stock.transfers.create', ['mode' => 'office']))
            ->post(route('stock.transfers.store'), [
                'transfer_mode' => 'OFFICE',
                'mode' => 'OFFICE',
                'date' => now()->toDateString(),
                'from_office_key' => 'main',
                'to_office_key' => 'branch',
                'from_rack_id' => $rack->id,
                'to_office_rack_name' => 'TRANSFER',
                'action' => 'draft',
                'lines' => [[
                    'is_select' => '1',
                    'entry_stock_id' => $stock->id,
                    'transfer_qty' => 1,
                ]],
            ]);

        $response->assertSessionDoesntHaveErrors(['transfer_mode']);
    }
}
