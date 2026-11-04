<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCompany;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvoiceMasterQuickCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_supplier_and_customer_invoice_lines_use_typeahead_create(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierInvoice = $this->followingRedirects()->get(route('supplier-invoices.create'));
        $supplierInvoice->assertOk();
        $supplierInvoice->assertSee('invoice-master-combobox', false);
        $supplierInvoice->assertSee('Type to filter or create…');
        $supplierInvoice->assertSee(route('masters.suppliers.quick-store'), false);
        $supplierInvoice->assertSee(route('masters.medicines.quick-store'), false);
        $supplierInvoice->assertSee(route('masters.groups.quick-store'), false);

        $customerInvoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $customerForm = $this->get(route('customer-invoices.edit', $customerInvoice));
        $customerForm->assertOk();
        $customerForm->assertSee('invoice-master-combobox', false);
        $customerForm->assertSee('js-master-combobox-search', false);
        $customerForm->assertSee('Type to filter or create…');
        $customerForm->assertSee(route('masters.medicines.quick-store'), false);
        $customerForm->assertSee(route('masters.potencies.quick-store'), false);
        $customerForm->assertSee(route('masters.companies.quick-store'), false);
        $customerForm->assertSee(route('masters.packings.quick-store'), false);
        $customerForm->assertSee(route('masters.racks.quick-store'), false);
        $customerForm->assertSee(route('masters.doctors.quick-store'), false);
        $customerForm->assertSee('invoice-doctor-search', false);
        $customerForm->assertSee('invoice-master-combobox.js', false);
    }

    public function test_quick_store_creates_named_masters(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $suffix = strtoupper(uniqid());

        $this->postJson(route('masters.suppliers.quick-store'), ['name' => 'Quick Supplier '.$suffix])
            ->assertCreated()
            ->assertJsonPath('name', 'QUICK SUPPLIER '.$suffix);

        $this->assertDatabaseHas('pharmacy_suppliers', [
            'name' => 'QUICK SUPPLIER '.$suffix,
        ]);

        foreach ([
            ['masters.medicines.quick-store', PharmacyMedicine::class, 'Quick Med '.$suffix],
            ['masters.potencies.quick-store', PharmacyPotency::class, 'Quick Pot '.$suffix],
            ['masters.packings.quick-store', PharmacyPacking::class, 'Quick Pack '.$suffix],
            ['masters.companies.quick-store', PharmacyCompany::class, 'Quick Co '.$suffix],
            ['masters.racks.quick-store', PharmacyRack::class, 'Quick Rack '.$suffix],
            ['masters.groups.quick-store', PharmacyGroup::class, 'Quick Group '.$suffix],
            ['masters.doctors.quick-store', PharmacyDoctor::class, 'Quick Doc '.$suffix],
        ] as [$routeName, $modelClass, $name]) {
            $this->postJson(route($routeName), ['name' => $name])->assertCreated();
            $this->assertTrue(
                $modelClass::query()->where('name', strtoupper($name))->exists()
            );
        }

        $group = PharmacyGroup::query()->where('name', 'QUICK GROUP '.$suffix)->first();
        $this->assertNotNull($group);
        $this->assertSame('rate', $group->type);
        $this->assertEquals(5.0, (float) $group->tax);
    }

    public function test_combobox_enter_passes_through_when_value_already_matched(): void
    {
        $comboboxJs = (string) file_get_contents(public_path('js/pharmacy/invoice-master-combobox.js'));

        $this->assertStringContainsString('invoice-master-advance', $comboboxJs);
        $this->assertStringContainsString('scheduleLineAdvance', $comboboxJs);
        $this->assertStringContainsString('alreadyMatched', $comboboxJs);
    }

    public function test_combobox_blur_and_enter_commit_a_wise_filtered_match(): void
    {
        $comboboxJs = (string) file_get_contents(public_path('js/pharmacy/invoice-master-combobox.js'));

        // Blur/Enter must resolve against the same starts-with filter order as the open list.
        $this->assertStringContainsString('var prefixMatches = filterOptions(select, typed);', $comboboxJs);
        $this->assertStringContainsString('allowCreate: false', $comboboxJs);
        $this->assertStringContainsString('function firstSelectableMatch', $comboboxJs);
        $this->assertStringContainsString('pendingTyped', $comboboxJs);
        $this->assertStringContainsString('prefixMatches.length >= 1', $comboboxJs);
        // Do not wipe an in-progress filter query when syncing an empty select.
        $this->assertStringContainsString('Do not wipe an in-progress A-wise filter query', $comboboxJs);
    }

    public function test_quick_store_requires_name(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->postJson(route('masters.medicines.quick-store'), ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->postJson(route('masters.suppliers.quick-store'), ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
