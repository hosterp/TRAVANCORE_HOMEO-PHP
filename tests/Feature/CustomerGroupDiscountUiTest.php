<?php

namespace Tests\Feature;

use App\Models\CustomerDiscount;
use App\Models\CustomerGroupDiscount;
use App\Models\PharmacyCompany;
use App\Models\User;
use Tests\TestCase;

class CustomerGroupDiscountUiTest extends TestCase
{
    public function test_customer_group_discount_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $category = CustomerDiscount::query()->firstOrCreate(
            ['name' => 'A'],
            ['discount_type' => 'percentage', 'value' => 0]
        );

        $list = $this->get(route('masters.customer-group-discounts.index'));
        $list->assertOk();
        $list->assertSee('Customer Group Discount');
        $list->assertSee('Price Category');
        $list->assertSee('New');

        $create = $this->get(route('masters.customer-group-discounts.create'));
        $create->assertOk();
        $create->assertSee('Price Category');
        $create->assertSee('Group Discount');
        $create->assertSee('Add a line');
        $create->assertSee('Company');
        $create->assertSee('Discount (%)');

        $company = PharmacyCompany::query()->first()
            ?? PharmacyCompany::create(['name' => 'ADEL']);

        $store = $this->post(route('masters.customer-group-discounts.store'), [
            'customer_discount_id' => $category->id,
            'lines' => [
                [
                    'company_id' => $company->id,
                    'group_id' => '',
                    'potency_id' => '',
                    'packing_id' => '',
                    'discount_percent' => 50,
                ],
            ],
        ]);

        $record = CustomerGroupDiscount::query()->where('customer_discount_id', $category->id)->latest('id')->first();
        $this->assertNotNull($record);
        $store->assertRedirect(route('masters.customer-group-discounts.edit', $record));
        $this->assertSame(1, $record->lines()->count());

        $edit = $this->get(route('masters.customer-group-discounts.edit', $record));
        $edit->assertOk();
        $edit->assertSee('A');
        $edit->assertSee('50');
    }
}
