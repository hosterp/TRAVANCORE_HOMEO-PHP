<?php

namespace Tests\Feature;

use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedicineCrudButtonsTest extends TestCase
{
    public function test_updating_medicine_without_new_image_keeps_existing_image(): void
    {
        Storage::fake('public');

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $path = UploadedFile::fake()->image('bottle.jpg')->store('medicines', 'public');
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CRYSTAL BOTTLE '.uniqid(),
            'image_path' => $path,
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $edit = $this->get(route('masters.medicines.edit', $medicine));
        $edit->assertOk();
        $edit->assertSee('/storage/'.ltrim($path, '/'), false);
        $edit->assertDontSee('http://localhost/storage/', false);

        $this->put(route('masters.medicines.update', $medicine), [
            'name' => $medicine->name,
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
        ])->assertRedirect(route('masters.medicines.edit', $medicine));

        $medicine->refresh();
        $this->assertSame($path, $medicine->image_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_updating_medicine_with_new_image_replaces_previous_file(): void
    {
        Storage::fake('public');

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $oldPath = UploadedFile::fake()->image('old.jpg')->store('medicines', 'public');
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'IMG REPLACE '.uniqid(),
            'image_path' => $oldPath,
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $this->put(route('masters.medicines.update', $medicine), [
            'name' => $medicine->name,
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
            'image' => UploadedFile::fake()->image('new.jpg'),
        ])->assertRedirect(route('masters.medicines.edit', $medicine));

        $medicine->refresh();
        $this->assertNotSame($oldPath, $medicine->image_path);
        $this->assertNotNull($medicine->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($medicine->image_path);
    }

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
        $create->assertDontSee('Can be Sold');
        $create->assertDontSee('Can be Purchased');
        $create->assertSee('Group');
        $create->assertSee('name="pharmacy_group_id"', false);
        $create->assertSee('id="pharmacy-group-field"', false);
        $create->assertSee('>Back</a>', false);
        $create->assertSee(route('masters.medicines.index'), false);
        $create->assertDontSee('Undefined variable');

        $group = PharmacyGroup::query()->first()
            ?? PharmacyGroup::query()->create([
                'name' => 'Test Group '.uniqid(),
                'type' => 'medicine',
                'tax' => '0',
            ]);

        $name = 'Button Test '.uniqid();
        $storedName = mb_strtoupper($name);
        $store = $this->post(route('masters.medicines.store'), [
            'name' => $name,
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
            'pharmacy_group_id' => $group->id,
        ]);
        $medicine = PharmacyMedicine::where('name', $storedName)->first();
        $this->assertNotNull($medicine);
        $this->assertSame($group->id, $medicine->pharmacy_group_id);
        $store->assertRedirect(route('masters.medicines.edit', $medicine));
        $store->assertSessionHas('success');

        $edit = $this->get(route('masters.medicines.edit', $medicine));
        $edit->assertOk();
        $edit->assertSee('Medicine Name');
        $edit->assertSee('General Information');
        $edit->assertSee($storedName);
        $edit->assertSee('Group');
        $edit->assertDontSee('Undefined variable');

        $updated = mb_strtoupper($name.' Updated');
        $update = $this->put(route('masters.medicines.update', $medicine), [
            'name' => $name.' Updated',
            'is_available' => '0',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
            'pharmacy_group_id' => $group->id,
        ]);
        $update->assertRedirect(route('masters.medicines.edit', $medicine));
        $medicine->refresh();
        $this->assertSame($updated, $medicine->name);
        $this->assertFalse($medicine->is_available);
        $this->assertNull($medicine->pharmacy_group_id);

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
