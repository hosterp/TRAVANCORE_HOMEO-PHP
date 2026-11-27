<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductSearchPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_cannot_load_product_search(): void
    {
        $this->getJson(route('product-search.show', ['medicine_id' => 1]))
            ->assertUnauthorized();
    }

    public function test_product_search_returns_potency_brand_and_stock_rows(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'PS Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => '0/14']);
        $packing = PharmacyPacking::query()->create(['name' => 'PET BOTTLE']);
        $company = PharmacyCompany::query()->create(['name' => 'PS Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => '100GM PET BOTTLE JAR',
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 25,
            'item_qty' => 25,
            'hold_qty' => 0,
            'mrp' => 120,
            'unit_price' => 100,
            'batch' => 'PS-BATCH-1',
            'gst_percent' => 5,
        ]);

        $response = $this->getJson(route('product-search.show', [
            'medicine_id' => $medicine->id,
        ]));

        $response->assertOk();
        $response->assertJsonPath('medicine.name', '100GM PET BOTTLE JAR');
        $response->assertJsonFragment([
            'id' => $potency->id,
            'label' => '0/14',
            'available_stock' => 25,
        ]);
        $response->assertJsonFragment([
            'entry_stock_id' => $stock->id,
            'batch' => 'PS-BATCH-1',
            'srate' => 100,
            'mrp' => 120,
            'stock' => 25,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'packing_name' => 'PET BOTTLE',
        ]);
        $response->assertJsonMissingPath('items');
    }

    public function test_product_search_reports_each_stocks_expiry_state(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'PS Expiry Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->firstOrCreate(['name' => 'QDS']);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'PS EXPIRY SYRUP '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $bank = function (string $batch, string $expDate) use ($medicine, $potency, $group): EntryStock {
            return EntryStock::query()->create([
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'group_id' => $group->id,
                'stock' => 10,
                'item_qty' => 10,
                'hold_qty' => 0,
                'mrp' => 50,
                'unit_price' => 40,
                'batch' => $batch,
                'exp_date' => $expDate,
            ]);
        };

        $expired = $bank('PS-EXPIRED', now()->subDays(5)->toDateString());
        $expiringSoon = $bank('PS-SOON', now()->addDays(20)->toDateString());
        $safe = $bank('PS-SAFE', now()->addDays(400)->toDateString());

        $response = $this->getJson(route('product-search.show', ['medicine_id' => $medicine->id]));
        $response->assertOk();

        $states = collect($response->json('stocks'))->keyBy('entry_stock_id');

        // Product search shades each row from its bucket, so expired stock stands out.
        $this->assertSame('expired', $states[$expired->id]['expiry_state']);
        $this->assertSame('expiring_30', $states[$expiringSoon->id]['expiry_state']);
        $this->assertSame('safe', $states[$safe->id]['expiry_state']);
    }

    public function test_product_search_hides_zero_stock_batches(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'PS Zero Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->firstOrCreate(['name' => 'TDS']);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'PS ZERO STOCK '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $empty = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'group_id' => $group->id,
            'stock' => 0,
            'item_qty' => 5,
            'hold_qty' => 0,
            'mrp' => 50,
            'unit_price' => 40,
            'batch' => 'PS-EMPTY',
        ]);

        $response = $this->getJson(route('product-search.show', ['medicine_id' => $medicine->id]));
        $response->assertOk();

        $stockIds = collect($response->json('stocks'))->pluck('entry_stock_id');

        // Batches with nothing left to sell are not offered in the picker.
        $this->assertFalse($stockIds->contains($empty->id));
    }

    public function test_product_search_requires_medicine_id(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $this->getJson(route('product-search.show'))
            ->assertStatus(422);
    }
}
