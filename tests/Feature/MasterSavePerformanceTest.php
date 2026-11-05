<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterSavePerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_medicine_edit_pager_stays_fast_with_large_catalog(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $now = now();
        $rows = [];
        for ($i = 0; $i < 1200; $i++) {
            $rows[] = [
                'name' => 'PERF MED '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($rows) === 200) {
                DB::table('pharmacy_medicines')->insert($rows);
                $rows = [];
            }
        }
        if ($rows !== []) {
            DB::table('pharmacy_medicines')->insert($rows);
        }

        $medicine = PharmacyMedicine::query()->where('name', 'PERF MED 0600')->firstOrFail();

        $started = microtime(true);
        $this->get(route('masters.medicines.edit', $medicine))
            ->assertOk()
            ->assertSee('PERF MED 0600', false);
        $elapsedMs = (microtime(true) - $started) * 1000;

        $this->assertLessThan(
            750,
            $elapsedMs,
            'Medicine edit with 1200+ rows should stay under 750ms (was loading every id into PHP).'
        );
    }

    public function test_medicine_potency_packing_save_round_trips_are_fast(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $suffix = strtoupper(uniqid());

        $started = microtime(true);
        $this->post(route('masters.medicines.store'), [
            'name' => 'SAVE MED '.$suffix,
            'is_available' => '1',
            'can_be_sold' => '1',
            'can_be_purchased' => '1',
        ])->assertRedirect();
        $medicineMs = (microtime(true) - $started) * 1000;

        $started = microtime(true);
        $this->post(route('masters.potencies.store'), [
            'name' => 'SAVE POT '.$suffix,
        ])->assertRedirect(route('masters.potencies.index'));
        $potencyMs = (microtime(true) - $started) * 1000;

        $started = microtime(true);
        $this->post(route('masters.packings.store'), [
            'name' => 'SAVE PACK '.$suffix,
        ])->assertRedirect(route('masters.packings.index'))
            ->assertSessionHas('success', 'Packing Created.');
        $packingMs = (microtime(true) - $started) * 1000;

        $this->assertTrue(
            PharmacyMedicine::query()->where('name', 'SAVE MED '.$suffix)->exists()
        );
        $this->assertTrue(
            PharmacyPotency::query()->where('name', 'SAVE POT '.$suffix)->exists()
        );
        $this->assertTrue(
            PharmacyPacking::query()->where('name', 'SAVE PACK '.$suffix)->exists()
        );

        $this->assertLessThan(500, $medicineMs, 'Medicine store redirect should be under 500ms.');
        $this->assertLessThan(500, $potencyMs, 'Potency store redirect should be under 500ms.');
        $this->assertLessThan(500, $packingMs, 'Packing store redirect should be under 500ms.');
    }
}
