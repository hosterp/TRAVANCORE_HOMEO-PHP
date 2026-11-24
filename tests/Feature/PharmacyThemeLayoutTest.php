<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PharmacyThemeLayoutTest extends TestCase
{
    public function test_pharmacy_layout_loads_global_green_theme_stylesheet(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        foreach ([
            route('pharmacy.home'),
            route('supplier-invoices.index'),
            route('customer-invoices.index'),
            route('masters.groups.index'),
            route('enquiries.index'),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('css/pharmacy/theme.css', false);
            $response->assertSee('css/pharmacy/sidebar.css', false);
        }
    }

    public function test_theme_stylesheet_includes_dropdown_caret_styles(): void
    {
        $css = file_get_contents(public_path('css/pharmacy/theme.css'));
        $this->assertNotFalse($css);
        $this->assertStringContainsString('appearance: none', $css);
        $this->assertStringContainsString('background-image: url("data:image/svg+xml', $css);
        $this->assertStringContainsString('pharm-dropdown-caret', $css);
        $this->assertStringContainsString('content: "▾"', $css);
        $this->assertStringContainsString('pharm-select-wrap', $css);

        $js = file_get_contents(public_path('js/pharmacy/dropdown-carets.js'));
        $this->assertNotFalse($js);
        $this->assertStringContainsString('pharm-dropdown-caret', $js);
        $this->assertStringContainsString('showPicker', $js);
    }

    public function test_pharmacy_layout_loads_dropdown_carets_script(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('pharmacy.home'))
            ->assertOk()
            ->assertSee('js/pharmacy/dropdown-carets.js', false);
    }

    public function test_theme_forces_full_width_tree_and_list_pages(): void
    {
        $css = file_get_contents(public_path('css/pharmacy/theme.css'));
        $this->assertNotFalse($css);
        $this->assertStringContainsString('All tree / list views — full screen width', $css);
        $this->assertStringContainsString('.invoice-list-page', $css);
        $this->assertStringContainsString('.si-tree-page', $css);
        $this->assertStringContainsString('.odoo-list-page', $css);
        $this->assertStringContainsString('max-width: none !important', $css);
    }
}
