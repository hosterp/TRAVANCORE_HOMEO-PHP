<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\User;
use Tests\TestCase;

class MedicineCrudButtonsTest extends TestCase
{
    public function test_create_edit_and_delete_medicine_buttons_work(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $index = $this->get(route('masters.medicines.index'));
        $index->assertOk();
        $index->assertSee('Create');
        $index->assertSee('>Back</a>', false);
        $index->assertSee(route('pharmacy.home'), false);
        $index->assertSee(route('masters.medicines.create'), false);

        $create = $this->get(route('masters.medicines.create'));
        $create->assertOk();
        $create->assertSee('Medicine Name');
        $create->assertSee('General Information');
        $create->assertSee('Can be Sold');
        $create->assertSee('>Back</a>', false);
        $create->assertSee(route('masters.medicines.index'), false);
        $create->assertDontSee('Undefined variable');

        $name = 'Button Test '.uniqid();
        $storedName = mb_strtoupper($name);
        $store = $this->post(route('masters.medicines.store'), [
            'name' => $name,
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
        ]);
        $medicine = PharmacyMedicine::where('name', $storedName)->first();
        $this->assertNotNull($medicine);
        $store->assertRedirect(route('masters.medicines.edit', $medicine));
        $store->assertSessionHas('success');

        $edit = $this->get(route('masters.medicines.edit', $medicine));
        $edit->assertOk();
        $edit->assertSee('Medicine Name');
        $edit->assertSee('General Information');
        $edit->assertSee($storedName);
        $edit->assertDontSee('Undefined variable');

        $updated = mb_strtoupper($name.' Updated');
        $update = $this->put(route('masters.medicines.update', $medicine), [
            'name' => $name.' Updated',
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
        ]);
        $update->assertRedirect(route('masters.medicines.edit', $medicine));
        $this->assertSame($updated, $medicine->fresh()->name);

        $list = $this->get(route('masters.medicines.index'));
        $list->assertOk();
        $list->assertSee('Create');
        $list->assertSee(route('masters.medicines.create'), false);

        $delete = $this->delete(route('masters.medicines.destroy', $medicine));
        $delete->assertRedirect(route('masters.medicines.index'));
        $delete->assertSessionHas('success');
        $this->assertNull(PharmacyMedicine::find($medicine->id));
    }
}
