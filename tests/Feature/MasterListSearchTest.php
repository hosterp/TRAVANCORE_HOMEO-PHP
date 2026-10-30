<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterListSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_tree_views_expose_search_and_filter_results(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $routes = [
            'masters.medicines.index',
            'masters.suppliers.index',
            'masters.packings.index',
            'masters.potencies.index',
            'masters.stock-locations.index',
            'masters.expense-types.index',
            'masters.bank-details.index',
            'masters.fiscal-years.index',
            'masters.account-periods.index',
            'masters.supplier-discounts.index',
            'masters.supplier-additional-discounts.index',
            'masters.companies.index',
            'masters.groups.index',
            'masters.racks.index',
            'masters.customers.index',
            'masters.responsibles.index',
            'masters.doctors.index',
            'masters.users.index',
            'masters.customer-discounts.index',
            'masters.customer-group-discounts.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();
            $response->assertSee('name="q"', false);
        }

        $matchMedicine = PharmacyMedicine::query()->create([
            'name' => 'ZZ SEARCH MED '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $otherMedicine = PharmacyMedicine::query()->create([
            'name' => 'AA OTHER MED '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $filtered = $this->get(route('masters.medicines.index', ['q' => 'ZZ SEARCH MED']));
        $filtered->assertOk();
        $filtered->assertSee($matchMedicine->name, false);
        $filtered->assertDontSee($otherMedicine->name, false);
        $filtered->assertSee('Clear', false);

        $matchSupplier = PharmacySupplier::query()->create([
            'name' => 'ZZ SEARCH SUP '.uniqid(),
            'place' => 'KOCHI',
        ]);
        $otherSupplier = PharmacySupplier::query()->create([
            'name' => 'AA OTHER SUP '.uniqid(),
            'place' => 'THRISSUR',
        ]);

        $suppliers = $this->get(route('masters.suppliers.index', ['q' => 'ZZ SEARCH SUP']));
        $suppliers->assertOk();
        $suppliers->assertSee($matchSupplier->name, false);
        $suppliers->assertDontSee($otherSupplier->name, false);

        $matchPacking = PharmacyPacking::query()->create(['name' => 'ZZ SEARCH PACK '.uniqid()]);
        $otherPacking = PharmacyPacking::query()->create(['name' => 'AA OTHER PACK '.uniqid()]);
        $packings = $this->get(route('masters.packings.index', ['q' => 'ZZ SEARCH PACK']));
        $packings->assertOk();
        $packings->assertSee($matchPacking->name, false);
        $packings->assertDontSee($otherPacking->name, false);

        $matchPotency = PharmacyPotency::query()->create(['name' => 'ZZ SEARCH POT '.uniqid()]);
        $otherPotency = PharmacyPotency::query()->create(['name' => 'AA OTHER POT '.uniqid()]);
        $potencies = $this->get(route('masters.potencies.index', ['q' => 'ZZ SEARCH POT']));
        $potencies->assertOk();
        $potencies->assertSee($matchPotency->name, false);
        $potencies->assertDontSee($otherPotency->name, false);

        $matchCompany = PharmacyCompany::query()->create(['name' => 'ZZ SEARCH CO '.uniqid()]);
        $otherCompany = PharmacyCompany::query()->create(['name' => 'AA OTHER CO '.uniqid()]);
        $companies = $this->get(route('masters.companies.index', ['q' => 'ZZ SEARCH CO']));
        $companies->assertOk();
        $companies->assertSee($matchCompany->name, false);
        $companies->assertDontSee($otherCompany->name, false);
    }
}
