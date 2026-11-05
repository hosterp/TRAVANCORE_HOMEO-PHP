<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MedicineNameTrimUniquenessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_medicine_name_is_trimmed_and_saved_uppercase(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $suffix = strtoupper(uniqid());
        $this->post(route('masters.medicines.store'), [
            'name' => ' arnica '.$suffix.' ',
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
        ])->assertRedirect();

        $medicine = PharmacyMedicine::query()
            ->where('name', 'ARNICA '.$suffix)
            ->first();

        $this->assertNotNull($medicine);
        $this->assertSame('ARNICA '.$suffix, $medicine->name);
        $this->assertStringNotContainsString('  ', $medicine->name);
    }

    public function test_case_insensitive_duplicate_medicine_name_is_rejected(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $suffix = strtoupper(uniqid());
        PharmacyMedicine::query()->create([
            'name' => 'ARNICA '.$suffix,
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        $this->from(route('masters.medicines.create'))
            ->post(route('masters.medicines.store'), [
                'name' => 'arnica '.$suffix,
                'is_available' => '1',
                'can_be_sold' => '1',
                'can_be_purchased' => '1',
            ])
            ->assertRedirect(route('masters.medicines.create'))
            ->assertSessionHasErrors(['name']);
    }
}
