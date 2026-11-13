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
        $supplierInvoice->assertDontSee('Type to filter', false);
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
        $customerForm->assertDontSee('Type to filter', false);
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
        // Product Search checkbox on: Enter on a selected Product opens the wizard.
        $this->assertStringContainsString('_onMedicineArrowDown', $comboboxJs);
        $this->assertStringContainsString('openProductSearchAfterPick', $comboboxJs);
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
        // Typing "v" must not use contains-anywhere matching (ADAM&EVE / AD LIV false positives).
        $this->assertStringContainsString('never "contains"', $comboboxJs);
        $this->assertStringContainsString('nameTokens', $comboboxJs);
        // Dropdown must sit below the input (rect.bottom + gap), not Math.min-shift up into the field.
        $this->assertStringContainsString('rect.bottom + gap', $comboboxJs);
        $this->assertStringContainsString('Never pull the panel up into the input', $comboboxJs);
        // Re-clicking a field must not hit the freshly opened list and jump focus away.
        $this->assertStringContainsString('armSuggestionClickGuard', $comboboxJs);
        $this->assertStringContainsString('pointerEvents', $comboboxJs);
        $this->assertStringNotContainsString(
            'Math.min(window.innerHeight - preferred - viewportPad, rect.bottom + 2)',
            $comboboxJs
        );
        // Portaled to body so header-table rows (e.g. Doctor) cannot paint through the list.
        $this->assertStringContainsString('document.body.appendChild(list)', $comboboxJs);
        $this->assertStringContainsString('restoreSuggestionsList', $comboboxJs);
    }

    public function test_a_wise_product_filter_rejects_contains_only_matches(): void
    {
        $script = <<<'JS'
function nameTokens(name) {
    return String(name || '').toLowerCase().match(/[a-z0-9]+/g) || [];
}
function matches(name, query) {
    name = String(name || '').trim().toLowerCase();
    query = String(query || '').trim().toLowerCase();
    if (!name || !query) return false;
    if (name.indexOf(query) === 0) return true;
    return nameTokens(name).some(function (word) { return word.indexOf(query) === 0; });
}
const names = ['V1','ADAM&EVE','ADAM&EVE PREMIUM','AD LIV','AD-LIV','ADONIS VER','ADVEN ALFA -A','VALERIANA'];
const hit = names.filter((n) => matches(n, 'v'));
console.log(JSON.stringify(hit));
JS;

        $tmp = tempnam(sys_get_temp_dir(), 'a_wise_');
        file_put_contents($tmp, $script);
        $out = trim((string) shell_exec('node '.escapeshellarg($tmp).' 2>/dev/null'));
        @unlink($tmp);

        $this->assertNotSame('', $out, 'Node must evaluate the A-wise filter helper.');
        $hit = json_decode($out, true);
        $this->assertIsArray($hit);
        $this->assertContains('V1', $hit);
        $this->assertContains('VALERIANA', $hit);
        $this->assertContains('ADONIS VER', $hit);
        $this->assertNotContains('ADAM&EVE', $hit);
        $this->assertNotContains('AD LIV', $hit);
        $this->assertNotContains('AD-LIV', $hit);
        $this->assertNotContains('ADVEN ALFA -A', $hit);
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
