<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierMasterCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_supplier_can_be_created_without_credit_or_discount_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $create = $this->get(route('masters.suppliers.create'));
        $create->assertOk();
        $create->assertDontSee('Credit Limit Amount', false);
        $create->assertDontSee('Credit Limit Days', false);
        $create->assertDontSee('name="credit_limit_amount"', false);
        $create->assertDontSee('name="credit_limit_days"', false);
        $create->assertDontSee('name="discount_category_id"', false);
        $create->assertDontSee('id="discount_category_id"', false);

        $name = 'Walk-in Supplier '.uniqid();

        $response = $this->post(route('masters.suppliers.store'), [
            'name' => $name,
            'place' => 'Kochi',
        ]);

        $response->assertRedirect(route('masters.suppliers.index'));

        $supplier = PharmacySupplier::query()
            ->where('name', 'ilike', mb_strtoupper($name).'%')
            ->latest('id')
            ->first();

        $this->assertNotNull($supplier);
        $this->assertEqualsWithDelta(0.0, (float) $supplier->credit_limit_amount, 0.01);
        $this->assertSame(0, (int) $supplier->credit_limit_days);
        $this->assertNull($supplier->discount_category_id);
    }

    public function test_supplier_create_page_and_tree_show_reg_dl_contact_columns(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $create = $this->get(route('masters.suppliers.create'));
        $create->assertOk();
        $create->assertSee('Create Supplier');
        $create->assertSee('Reg No');
        $create->assertSee('DL No');
        $create->assertSee('State');
        $create->assertSee('name="reg_no"', false);
        $create->assertSee('name="dl_no"', false);
        $create->assertSee('name="state"', false);
        $create->assertSee('name="is_b2c"', false);
        $create->assertSee('name="is_interstate"', false);
        $create->assertSee('Interstate');
        $create->assertDontSee('Interstate Customer');
        $create->assertSee('Kerala-32');
        $create->assertSee('Tamil Nadu-33');
        $create->assertSee('Statewise Number');
        $create->assertSee('LADAKH (NEWLY ADDED)-38');
        $create->assertSee('name="mobile"', false);
        $create->assertSee('name="email"', false);

        $name = 'Tree Supplier '.uniqid();
        $regNo = 'REG-'.uniqid();
        $dlNo = 'DL-'.uniqid();
        $this->post(route('masters.suppliers.store'), [
            'name' => $name,
            'place' => 'Kochi',
            'state' => 'Kerala-32',
            'reg_no' => $regNo,
            'dl_no' => $dlNo,
            'is_b2c' => '1',
            'is_interstate' => '1',
            'mobile' => '9876543210',
            'email' => 'supplier@example.com',
        ])->assertRedirect(route('masters.suppliers.index'));

        $this->assertTrue(
            (bool) PharmacySupplier::query()
                ->where('reg_no', strtoupper($regNo))
                ->where('is_interstate', true)
                ->where('state', 'Kerala-32')
                ->exists()
        );

        $list = $this->get(route('masters.suppliers.index', ['q' => strtoupper($regNo)]));
        $list->assertOk();
        $list->assertSee('>Reg No</th>', false);
        $list->assertSee('>B2C</th>', false);
        $list->assertSee('>DL No</th>', false);
        $list->assertSee('>Mobile</th>', false);
        $list->assertSee('>Email</th>', false);
        $list->assertDontSee('>Place</th>', false);
        $list->assertSee(strtoupper($regNo));
        $list->assertSee(strtoupper($dlNo));
        $list->assertSee('9876543210');
        $list->assertSee('supplier@example.com');
        $list->assertSee('Yes');
    }
}
