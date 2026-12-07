<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyMedicine;
use App\Models\User;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterOptionsLiveRefreshTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_options_lists_newly_created_master_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        PharmacyMasterOptions::forgetAll();

        $name = 'LIVE REFRESH CUSTOMER '.strtoupper(uniqid());
        PharmacyCustomer::query()->create([
            'name' => $name,
            'phone' => '9000000101',
            'is_b2b' => false,
            'is_b2c' => true,
        ]);
        PharmacyMasterOptions::forgetAll();

        $this->getJson(route('masters.customers.options'))
            ->assertOk()
            ->assertJsonFragment([
                'name' => $name,
                'phone' => '9000000101',
            ]);
    }

    public function test_customer_invoice_form_wires_live_customer_options_refresh(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('customerOptionsUrl', false)
            ->assertSee('refreshCustomerCatalog', false)
            ->assertSee('refreshLiveMasterLists', false)
            ->assertSee('pharmacy-masters', false)
            ->assertSee('masters\/customers\/options', false)
            ->assertSee('/masters/options/doctors', false)
            ->assertSee('/masters/options/responsibles', false)
            ->assertSee('/masters/options/medicines', false)
            ->assertSee('/masters/options/potencies', false)
            ->assertSee('/masters/options/companies', false)
            ->assertSee('/masters/options/packings', false)
            ->assertSee('/masters/options/groups', false)
            ->assertSee('/masters/options/racks', false);
    }

    public function test_master_medicine_options_include_new_product(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'LIVE PRODUCT '.strtoupper(uniqid());
        PharmacyMedicine::query()->create([
            'name' => $name,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        PharmacyMasterOptions::forgetAll();

        $this->getJson(route('masters.options', ['type' => 'medicines']))
            ->assertOk()
            ->assertJsonFragment(['name' => $name]);
    }

    public function test_unavailable_medicines_are_hidden_from_invoice_product_options(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $availableName = 'AVAILABLE PRODUCT '.strtoupper(uniqid());
        $unavailableName = 'UNAVAILABLE PRODUCT '.strtoupper(uniqid());

        PharmacyMedicine::query()->create([
            'name' => $availableName,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        PharmacyMedicine::query()->create([
            'name' => $unavailableName,
            'can_be_sold' => true,
            'is_available' => false,
        ]);
        PharmacyMasterOptions::forgetAll();

        $this->assertTrue(
            PharmacyMasterOptions::sellableMedicines()->contains(fn ($medicine) => $medicine->name === $availableName)
        );
        $this->assertFalse(
            PharmacyMasterOptions::sellableMedicines()->contains(fn ($medicine) => $medicine->name === $unavailableName)
        );

        $this->getJson(route('masters.options', ['type' => 'medicines']))
            ->assertOk()
            ->assertJsonFragment(['name' => $availableName])
            ->assertJsonMissing(['name' => $unavailableName]);
    }

    public function test_master_doctor_options_include_new_doctor(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $name = 'LIVE DOCTOR '.strtoupper(uniqid());
        PharmacyDoctor::query()->create(['name' => $name]);
        PharmacyMasterOptions::forgetAll();

        $this->getJson(route('masters.options', ['type' => 'doctors']))
            ->assertOk()
            ->assertJsonFragment(['name' => $name]);
    }

    public function test_guest_cannot_fetch_customer_options(): void
    {
        $this->getJson(route('masters.customers.options'))
            ->assertUnauthorized();
    }

    public function test_unknown_master_options_type_is_not_found(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->getJson(url('/masters/options/not-a-type'))
            ->assertNotFound();
    }

    public function test_quick_store_clears_master_options_cache(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        // Warm the customer options cache with the previous list.
        PharmacyMasterOptions::customers();

        $name = 'CACHE BUST CUSTOMER '.strtoupper(uniqid());
        $this->postJson(route('masters.customers.quick-store'), [
            'name' => $name,
            'phone' => '9000000102',
        ])->assertCreated();

        $this->getJson(route('masters.customers.options'))
            ->assertOk()
            ->assertJsonFragment(['name' => $name]);
    }
}
