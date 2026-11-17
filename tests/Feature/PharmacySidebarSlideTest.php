<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PharmacySidebarSlideTest extends TestCase
{
    public function test_pharmacy_layout_uses_top_main_menu_without_sliding_sidebar(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee('id="pharmacy-topnav"', false);
        $response->assertSee('id="pharmacy-top-nav"', false);
        $response->assertSee('pharmacy-shell--topnav', false);
        $response->assertSee('pharmacy-topnav-brand', false);
        $response->assertDontSee('id="pharmacy-sidebar"', false);
        $response->assertDontSee('pharmacy-sidebar-slide-btn', false);
        $response->assertDontSee('pharmacy-sidebar-reopen', false);
        $response->assertDontSee('pharmacy.sidebar.collapsed', false);
        $response->assertDontSee('pharmacy-shell--sidebar-collapsed', false);
        $response->assertSee('css/pharmacy/sidebar.css', false);
    }
}
