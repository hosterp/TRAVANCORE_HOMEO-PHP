<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PharmacySidebarSlideTest extends TestCase
{
    public function test_pharmacy_layout_includes_sliding_sidebar_controls(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee('id="pharmacy-sidebar"', false);
        $response->assertSee('pharmacy-sidebar-slide-btn', false);
        $response->assertSee('pharmacy-sidebar-reopen', false);
        $response->assertSee('pharmacy.sidebar.collapsed', false);
        $response->assertSee('pharmacy-shell--sidebar-collapsed', false);
        $response->assertSee('Hide menu');
        $response->assertSee('Show menu');
        $response->assertSee('css/pharmacy/sidebar.css', false);
    }
}
