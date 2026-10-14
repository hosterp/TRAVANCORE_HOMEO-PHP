<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class EnquiryMenuNavTest extends TestCase
{
    public function test_main_menu_includes_enquiry_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('>Enquiry</a>', false);
        $home->assertSee(route('enquiries.index'), false);
    }

    public function test_enquiry_index_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('enquiries.index'))
            ->assertOk()
            ->assertSee('Enquiry')
            ->assertSee('New Enquiry')
            ->assertSee('Date')
            ->assertSee('Customer')
            ->assertSee('Phone Number')
            ->assertSee('Address')
            ->assertSee('Status')
            ->assertSee(route('enquiries.create'), false);
    }
}
