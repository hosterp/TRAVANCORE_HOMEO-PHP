<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerNameTrailingSpaceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_quick_store_keeps_trailing_spaces_and_creates_distinct_customers(): void
    {
        $this->actingAsAdmin();

        $base = 'TRAIL'.strtoupper(uniqid());
        $names = [$base, $base.' ', $base.'  '];
        $ids = [];

        foreach ($names as $name) {
            $response = $this->postJson(route('masters.customers.quick-store'), [
                'name' => $name,
            ]);

            $response->assertCreated()
                ->assertJsonPath('name', $name);

            $ids[] = (int) $response->json('id');
        }

        $this->assertCount(3, array_unique($ids));
        foreach ($names as $index => $name) {
            $stored = PharmacyCustomer::query()->whereKey($ids[$index])->value('name');
            $this->assertSame($name, $stored);
        }

        // The NO PAD collation distinguishes the names at the database level too.
        $this->assertSame(1, PharmacyCustomer::query()->where('name', $base)->count());
        $this->assertSame(1, PharmacyCustomer::query()->where('name', $base.' ')->count());
        $this->assertSame(1, PharmacyCustomer::query()->where('name', $base.'  ')->count());

        $this->postJson(route('masters.customers.quick-store'), [
            'name' => $base.' ',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_quick_store_uppercases_name_without_trimming_spaces(): void
    {
        $this->actingAsAdmin();

        $base = 'lowtrail'.uniqid();
        $names = [$base, $base.' ', $base.'  '];

        foreach ($names as $typed) {
            $stored = strtoupper($typed);

            $response = $this->postJson(route('masters.customers.quick-store'), [
                'name' => $typed,
            ]);

            $response->assertCreated()
                ->assertJsonPath('name', $stored);

            $this->assertSame(
                $stored,
                PharmacyCustomer::query()->whereKey((int) $response->json('id'))->value('name')
            );
        }
    }

    public function test_quick_store_rejects_all_space_name(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('masters.customers.quick-store'), [
            'name' => '   ',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_quick_update_preserves_trailing_spaces_and_checks_duplicates(): void
    {
        $this->actingAsAdmin();

        $base = 'UPDTRAIL'.strtoupper(uniqid());
        $customer = PharmacyCustomer::query()->create([
            'name' => $base.' ',
            'phone' => '9000000000',
        ]);
        $other = PharmacyCustomer::query()->create([
            'name' => $base,
            'phone' => '9000000001',
        ]);

        $this->putJson(route('masters.customers.quick-update', $customer), [
            'name' => $base.'  ',
            'phone' => '9111111111',
        ])->assertOk()
            ->assertJsonPath('id', $customer->id)
            ->assertJsonPath('name', $base.'  ');

        $this->assertSame($base.'  ', PharmacyCustomer::query()->whereKey($customer->id)->value('name'));

        $this->putJson(route('masters.customers.quick-update', $customer), [
            'name' => $other->name,
            'phone' => '9111111111',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->putJson(route('masters.customers.quick-update', $customer), [
            'name' => '   ',
            'phone' => '9111111111',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->assertSame($base.'  ', PharmacyCustomer::query()->whereKey($customer->id)->value('name'));
    }

    public function test_editing_legacy_duplicate_customer_case_still_saves_when_name_is_unchanged(): void
    {
        $this->actingAsAdmin();

        $base = strtolower('LEGACY'.uniqid());
        $first = PharmacyCustomer::query()->create([
            'name' => $base,
            'phone' => '9000000030',
        ]);
        $second = PharmacyCustomer::query()->create([
            'name' => $base,
            'phone' => '9000000031',
        ]);

        $this->putJson(route('masters.customers.quick-update', $first), [
            'name' => $base,
            'phone' => '9111111130',
        ])->assertOk()
            ->assertJsonPath('id', $first->id)
            ->assertJsonPath('name', strtoupper($base));

        $this->assertSame('9111111130', PharmacyCustomer::query()->whereKey($first->id)->value('phone'));

        $this->put(route('masters.customers.update', $second), [
            'name' => $base,
            'phone' => '9111111131',
        ])->assertRedirect();

        $this->assertSame('9111111131', PharmacyCustomer::query()->whereKey($second->id)->value('phone'));
    }

    public function test_master_customer_form_preserves_trailing_spaces(): void
    {
        $this->actingAsAdmin();

        $name = 'FORM TRAIL '.strtoupper(uniqid()).'  ';

        $this->post(route('masters.customers.store'), [
            'name' => $name,
            'phone' => '9000000010',
        ])->assertRedirect();

        $customer = PharmacyCustomer::query()->where('phone', '9000000010')->latest('id')->first();
        $this->assertNotNull($customer);
        $this->assertSame($name, $customer->name);
    }

    public function test_customer_options_preserve_trailing_space_names(): void
    {
        $this->actingAsAdmin();

        $base = 'OPTSTRAIL'.strtoupper(uniqid());
        $names = [$base, $base.' ', $base.'  '];

        foreach ($names as $name) {
            $this->postJson(route('masters.customers.quick-store'), [
                'name' => $name,
            ])->assertCreated();
        }
        PharmacyMasterOptions::forgetAll();

        $response = $this->getJson(route('masters.customers.options'));
        $response->assertOk();

        $listedNames = collect($response->json('customers'))->pluck('name')->all();
        foreach ($names as $name) {
            $this->assertContains($name, $listedNames);
        }
    }

    public function test_customer_invoice_saves_selected_customer_id_and_reopens_with_exact_name(): void
    {
        $this->actingAsAdmin();

        $base = 'INVTRAIL'.strtoupper(uniqid());
        $target = PharmacyCustomer::query()->create([
            'name' => $base.'  ',
            'phone' => '9000000020',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $target->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertSame((int) $target->id, (int) $invoice->fresh()->pharmacy_customer_id);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();

        $html = (string) $edit->getContent();
        $this->assertMatchesRegularExpression(
            '/id="invoice-customer"\s+value="'.$target->id.'"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/id="invoice-customer-search"\s+class="[^"]*"\s+value="'.preg_quote($base.'  ', '/').'"/',
            $html
        );
    }

    public function test_customer_form_script_filters_raw_text_and_auto_highlights_first_suggestion(): void
    {
        $this->actingAsAdmin();

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee("if (query === '')", false)
            ->assertSee('var hasTyped = /\S/.test(rawTyped);', false)
            ->assertSee('findExactCustomerOption(rawValue)', false)
            ->assertSee('if (!/\S/.test(rawTypedValue))', false)
            ->assertSee("String(customerSearchField.value || '') === ''", false)
            ->assertSee('if (lower === q) {', false)
            ->assertSee('var trailingSpaceQuery = /\s$/.test(rawTyped);', false)
            ->assertSee('if (firstIsCreate || firstIsExact || !trailingSpaceQuery) {', false)
            ->assertSee('customerActiveIndex = 0;', false)
            ->assertSee('if (item && item.__create) {', false)
            ->assertSee('} else if (item && item.value) {', false)
            ->assertSee("empty.textContent = rawTyped !== '' ? 'No customer found' : 'No customers in list';", false)
            ->assertSee("New customer \"' + rawTyped + '\"", false);

        $css = (string) file_get_contents(public_path('css/pharmacy/billing-ui.css'));
        $this->assertStringContainsString('.invoice-customer-suggestion.is-active', $css);
        $this->assertStringContainsString('background: #2563eb;', $css);
    }

    public function test_customer_name_trailing_spaces_and_auto_highlight_apply_to_every_customer_invoice_form(): void
    {
        $this->actingAsAdmin();

        $name = 'ALLINV TRAIL '.strtoupper(uniqid()).'  ';
        $customer = PharmacyCustomer::query()->create([
            'name' => $name,
            'phone' => '9000000040',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'pharmacy_customer_id' => $customer->id,
        ]);

        $routeNames = [
            'customer-invoices.edit',
            'b2b-invoices.edit',
            'holding-invoices.edit',
            'packing-slips.edit',
            'quotations.edit',
            'credit-notes.edit',
        ];

        foreach ($routeNames as $routeName) {
            $invoice->update([
                'is_b2b_invoice' => $routeName === 'b2b-invoices.edit',
                'is_holding_invoice' => $routeName === 'holding-invoices.edit',
                'holding_is_open' => $routeName === 'holding-invoices.edit',
                'is_packing_invoice' => $routeName === 'packing-slips.edit',
                'is_quotation_invoice' => $routeName === 'quotations.edit',
                'quotation_is_open' => $routeName === 'quotations.edit',
                'is_credit_note' => $routeName === 'credit-notes.edit',
                'is_debit_note' => false,
            ]);

            $this->get(route($routeName, $invoice))
                ->assertOk()
                ->assertSee('id="invoice-customer-combobox"', false)
                ->assertSee('id="invoice-customer-search"', false)
                ->assertSee('value="'.$name.'"', false)
                ->assertSee('filterCustomerOptions(rawTyped)', false)
                ->assertSee('if (firstIsCreate || firstIsExact || !trailingSpaceQuery) {', false)
                ->assertSee('customerActiveIndex = 0;', false)
                ->assertSee('findExactCustomerOption(rawValue)', false);
        }
    }

    public function test_master_customer_form_place_sync_does_not_trim_customer_name(): void
    {
        $this->actingAsAdmin();

        $this->get(route('masters.customers.create'))
            ->assertOk()
            ->assertSee("var nm = String(nameEl.value || '');", false)
            ->assertDontSee("var nm = (nameEl.value || '').trim();", false);
    }

    private function actingAsAdmin(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }
}
