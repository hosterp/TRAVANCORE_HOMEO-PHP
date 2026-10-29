<?php

namespace Tests\Feature;

use App\Models\PharmacyRack;
use App\Models\User;
use Tests\TestCase;

class RackPageUiTest extends TestCase
{
    public function test_rack_list_and_form_match_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $rack = PharmacyRack::query()->first()
            ?? PharmacyRack::create(['name' => 'UI Rack '.uniqid(), 'position' => 'A-1']);

        $list = $this->get(route('masters.racks.index'));
        $list->assertOk();
        $list->assertSee('New');
        $list->assertSee('Rack Name');
        $list->assertDontSee('Color & Status Reference');
        $list->assertSee(route('masters.racks.create'), false);
        $list->assertSee('odoo-clickable-row', false);
        $list->assertSee('data-href="'.route('masters.racks.edit', $rack).'"', false);

        $create = $this->get(route('masters.racks.create'));
        $create->assertOk();
        $create->assertSee('General Information');
        $create->assertSee('Rack Name');
        $create->assertSee('Add a line');
        $create->assertSee('>Back</a>', false);
        $create->assertSee(route('masters.racks.index'), false);

        $edit = $this->get(route('masters.racks.edit', $rack));
        $edit->assertOk();
        $edit->assertSee($rack->name);
        $edit->assertSee('Discard');
        $edit->assertSee('>Back</a>', false);
    }
}
