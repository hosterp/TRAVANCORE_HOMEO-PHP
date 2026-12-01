<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MasterGridEnterAddLineTest extends TestCase
{
    private function staffUser(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }

    public function test_group_lines_start_a_new_line_on_enter_at_the_end_of_a_row(): void
    {
        $this->actingAs($this->staffUser());

        $page = $this->get(route('masters.groups.create'));
        $page->assertOk();
        $page->assertSee("bindEnterWalk('product-links-table', 'add-product-link')", false);
        $page->assertSee("bindEnterWalk('potency-links-table', 'add-potency-link')", false);
        $page->assertSee('start a new line', false);
    }

    public function test_customer_group_discount_lines_start_a_new_line_on_enter(): void
    {
        $this->actingAs($this->staffUser());

        $page = $this->get(route('masters.customer-group-discounts.create'));
        $page->assertOk();
        $page->assertSee("linesTable.addEventListener('keydown'", false);
        $page->assertSee('id="add-cgd-line"', false);
    }
}
