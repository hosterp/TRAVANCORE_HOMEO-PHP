<?php

namespace Tests\Feature;

use App\Models\PharmacyGroup;
use App\Models\PharmacyPotency;
use App\Models\User;
use Tests\TestCase;

class GroupPageUiTest extends TestCase
{
    public function test_group_list_and_form_match_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $list = $this->get(route('masters.groups.index'));
        $list->assertOk();
        $list->assertSee('New');
        $list->assertSee('Group Name');
        $list->assertDontSee('Color & Status Reference');

        $create = $this->get(route('masters.groups.create'));
        $create->assertOk();
        $create->assertSee('Group and Potency-Product Link');
        $create->assertSee('Group Link');
        $create->assertSee('Potency Link');
        $create->assertSee('Add a line');

        $potency = PharmacyPotency::query()->first()
            ?? PharmacyPotency::create(['name' => '0/14']);

        $store = $this->post(route('masters.groups.store'), [
            'name' => 'JAMES UI '.uniqid(),
            'hsn' => '3005',
            'type' => 'rate',
            'tax' => 12,
            'product_links' => [
                ['medicine_id' => '', 'potency_id' => '', 'packing_id' => '', 'company_id' => '', 'tax' => 0, 'hsn' => ''],
            ],
            'potency_links' => [
                ['potency_id' => $potency->id, 'tax' => 5, 'hsn' => '3004'],
            ],
        ]);

        $group = PharmacyGroup::where('name', 'like', 'JAMES UI %')->latest('id')->first();
        $this->assertNotNull($group);
        $store->assertRedirect(route('masters.groups.edit', $group));
        $this->assertSame(1, $group->potencyLinks()->count());

        $edit = $this->get(route('masters.groups.edit', $group));
        $edit->assertOk();
        $edit->assertSee('3005');
        $edit->assertSee('Rate Tax');
    }
}
