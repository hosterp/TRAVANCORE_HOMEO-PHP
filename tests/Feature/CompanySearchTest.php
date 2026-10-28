<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CompanySearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_company_index_shows_search_and_filters_by_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $match = PharmacyCompany::query()->create(['name' => 'ALPHA SEARCH CO '.uniqid()]);
        $other = PharmacyCompany::query()->create(['name' => 'BETA OTHER CO '.uniqid()]);

        $index = $this->get(route('masters.companies.index'));
        $index->assertOk();
        $index->assertSee('name="q"', false);
        $index->assertSee('Search company name', false);
        $index->assertSee($match->name, false);
        $index->assertSee($other->name, false);

        $filtered = $this->get(route('masters.companies.index', ['q' => 'ALPHA SEARCH']));
        $filtered->assertOk();
        $filtered->assertSee($match->name, false);
        $filtered->assertDontSee($other->name, false);
        $filtered->assertSee('Clear', false);
    }
}
