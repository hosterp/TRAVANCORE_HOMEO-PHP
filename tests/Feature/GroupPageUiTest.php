<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GroupPageUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_group_list_and_form_match_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $list = $this->get(route('masters.groups.index'));
        $list->assertOk();
        $list->assertSee('Create</a>', false);
        $list->assertSee('Search group or HSN', false);
        $list->assertSee('>Search</button>', false);
        $list->assertDontSee('Search group, HSN, type', false);
        $list->assertSee('Group Name');
        $list->assertDontSee('Color & Status Reference');
        $list->assertSee('odoo-clickable-row', false);

        $create = $this->get(route('masters.groups.create'));
        $create->assertOk();
        $create->assertSee('Group and Potency-Product Link');
        $create->assertSee('Group Link');
        $create->assertSee('Potency Link');
        $create->assertSee('Add a line');
        $create->assertSee('Create</a>', false);
        $create->assertSee('invoice-master-combobox', false);
        $create->assertSee('js-master-combobox-search', false);
        $create->assertDontSee('Type to search or create', false);
        $create->assertSee(route('masters.medicines.quick-store'), false);
        $create->assertSee(route('masters.potencies.quick-store'), false);
        $create->assertSee(route('masters.packings.quick-store'), false);
        $create->assertSee(route('masters.companies.quick-store'), false);
        $create->assertSee('/masters/options/medicines', false);
        $create->assertSee('/masters/options/potencies', false);
        $create->assertSee('PharmacyInvoiceMasterCombobox', false);
        $create->assertSee('bindMasterComboboxes', false);

        $potency = PharmacyPotency::query()->first()
            ?? PharmacyPotency::create(['name' => '0/14']);

        $name = 'JAMES UI '.uniqid();
        $store = $this->post(route('masters.groups.store'), [
            'name' => $name,
            'hsn' => '3005',
            'type' => 'rate',
            'tax' => 12,
            'product_links' => [
                ['medicine_id' => '', 'potency_id' => '', 'packing_id' => '', 'company_id' => '', 'tax' => 0, 'hsn' => ''],
            ],
            'potency_links' => [
                ['potency_id' => $potency->id, 'tax' => 5, 'hsn' => '3004'],
            ],
        ]);

        $group = PharmacyGroup::where('name', mb_strtoupper($name))->latest('id')->first();
        $this->assertNotNull($group);
        $store->assertRedirect(route('masters.groups.edit', $group));
        $this->assertSame(1, $group->potencyLinks()->count());

        $edit = $this->get(route('masters.groups.edit', $group));
        $edit->assertOk();
        $edit->assertSee('3005');
        $edit->assertSee('Rate Tax');
        $edit->assertSee('>Back</a>', false);
        $edit->assertSee('Supplier Invoice', false);
        $edit->assertSee(route('supplier-invoices.create'), false);
    }

    public function test_group_tree_search_filters_by_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $suffix = uniqid();
        $match = PharmacyGroup::query()->create([
            'name' => 'SEARCH HIT '.$suffix,
            'hsn' => '1111',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $other = PharmacyGroup::query()->create([
            'name' => 'OTHER GROUP '.$suffix,
            'hsn' => '2222',
            'type' => 'rate',
            'tax' => 12,
        ]);

        $response = $this->get(route('masters.groups.index', ['q' => 'SEARCH HIT '.$suffix]));
        $response->assertOk();
        $response->assertSee($match->name);
        $response->assertSee('Clear');
        $response->assertDontSee($other->name, false);
    }

    public function test_group_product_link_syncs_medicine_group_for_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GROUP LINK MED '.uniqid(),
            'can_be_sold' => true,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GL POT '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GL PACK '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GL CO '.uniqid()]);

        // Warm stale cache (medicine has no group yet) — store must invalidate it.
        PharmacyMasterOptions::forgetAll();
        $stale = PharmacyMasterOptions::sellableMedicines()->firstWhere('id', $medicine->id);
        $this->assertNotNull($stale);
        $this->assertNull($stale->pharmacy_group_id);

        $name = 'GROUP LINK '.uniqid();
        $store = $this->post(route('masters.groups.store'), [
            'name' => $name,
            'type' => 'rate',
            'tax' => 5,
            'product_links' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'tax' => 10,
                'hsn' => '3004',
            ]],
            'potency_links' => [],
        ]);

        $group = PharmacyGroup::where('name', mb_strtoupper($name))->latest('id')->first();
        $this->assertNotNull($group);
        $store->assertRedirect(route('masters.groups.edit', $group));
        $this->assertSame($group->id, (int) $medicine->fresh()->pharmacy_group_id);
        $this->assertSame(1, $group->productLinks()->count());

        // Master options cache must refresh so CI product options carry data-group-id immediately.
        $cached = PharmacyMasterOptions::sellableMedicines()
            ->firstWhere('id', $medicine->id);
        $this->assertNotNull($cached);
        $this->assertSame($group->id, (int) $cached->pharmacy_group_id);
    }
}
