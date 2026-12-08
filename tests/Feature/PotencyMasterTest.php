<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PotencyMasterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_potency_form_shows_discard_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $create = $this->get(route('masters.potencies.create'));
        $create->assertOk();
        $create->assertSee('Discard');
        $create->assertSee(route('masters.potencies.index'), false);

        $potency = PharmacyPotency::query()->create(['name' => 'POT DISCARD '.uniqid()]);
        $edit = $this->get(route('masters.potencies.edit', $potency));
        $edit->assertOk();
        $edit->assertSee('Discard');
        $edit->assertSee(route('masters.potencies.index'), false);
    }

    public function test_unused_potency_can_be_soft_deleted(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $potency = PharmacyPotency::query()->create(['name' => 'POT FREE '.uniqid()]);

        $this->delete(route('masters.potencies.destroy', $potency))
            ->assertRedirect(route('masters.potencies.index'))
            ->assertSessionHas('success');

        $this->assertNull(PharmacyPotency::query()->find($potency->id));
        $this->assertNotNull(PharmacyPotency::withTrashed()->find($potency->id));
        $this->assertNotNull(PharmacyPotency::withTrashed()->find($potency->id)?->deleted_at);
    }

    public function test_potency_linked_to_stock_is_soft_deleted_without_touching_stock(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $potency = PharmacyPotency::query()->create(['name' => 'POT USED '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'POT USED MED '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'stock' => 10,
            'hold_qty' => 0,
            'mrp' => 50,
            'batch' => 'POT-BATCH-'.uniqid(),
        ]);

        $this->assertTrue($potency->isLinkedToTransactions());

        $this->delete(route('masters.potencies.destroy', $potency))
            ->assertRedirect(route('masters.potencies.index'))
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertNull(PharmacyPotency::query()->find($potency->id));
        $trashed = PharmacyPotency::withTrashed()->find($potency->id);
        $this->assertNotNull($trashed);
        $this->assertNotNull($trashed->deleted_at);

        $stock->refresh();
        $this->assertSame($potency->id, (int) $stock->potency_id);
        $this->assertSame(10.0, (float) $stock->stock);
        $this->assertSame($potency->name, $stock->potency?->name);
    }
}
