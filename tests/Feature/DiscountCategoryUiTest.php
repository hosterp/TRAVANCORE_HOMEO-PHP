<?php

namespace Tests\Feature;

use App\Models\CustomerDiscount;
use App\Models\User;
use Tests\TestCase;

class DiscountCategoryUiTest extends TestCase
{
    public function test_discount_category_list_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        CustomerDiscount::query()->firstOrCreate(
            ['name' => 'A'],
            ['discount_type' => 'percentage', 'value' => 0]
        );

        $list = $this->get(route('masters.customer-discounts.index'));
        $list->assertOk();
        $list->assertSee('Discount Category');
        $list->assertSee('New');
        $list->assertSee('Discount Type');
        $list->assertSee('Value');
        $list->assertDontSee('Color & Status Reference');
        $list->assertSee('Percentage');

        $create = $this->get(route('masters.customer-discounts.create'));
        $create->assertOk();
        $create->assertSee('Discount Category');
        $create->assertSee('Discard');
    }
}
