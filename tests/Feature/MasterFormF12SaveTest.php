<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MasterFormF12SaveTest extends TestCase
{
    private function staffUser(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }

    public function test_master_forms_handle_f12_as_save(): void
    {
        $this->actingAs($this->staffUser());

        $page = $this->get(route('masters.groups.create'));
        $page->assertOk();
        $page->assertSee('findMasterSaveButton', false);
        $page->assertSee("e.key === 'F12'", false);
        $page->assertSee("indexOf('/masters/') === 0", false);
        $page->assertSee('<button class="btn-primary" type="submit">Save</button>', false);
    }

    public function test_plain_master_form_also_renders_the_f12_save_handler(): void
    {
        $this->actingAs($this->staffUser());

        $page = $this->get(route('masters.potencies.create'));
        $page->assertOk();
        $page->assertSee('findMasterSaveButton', false);
        $page->assertSee('<button class="btn-primary" type="submit">Save</button>', false);
    }
}
