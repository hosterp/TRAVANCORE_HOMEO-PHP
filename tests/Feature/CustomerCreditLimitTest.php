<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Models\User;
use App\Services\Pharmacy\PaymentAllocationService;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerCreditLimitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_form_shows_credit_fields_and_add_credit(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('masters.customers.create'));
        $response->assertOk();
        $response->assertSee('Credit Limit Amount');
        $response->assertSee('Credit Used');
        $response->assertSee('Credit Remaining');
        $response->assertSee('Credit Limit Days');
        $response->assertSee('Credit End Date');
        $response->assertSee('Add Credit');
        $response->assertSee('name="credit_add_amount"', false);
        $response->assertSee('name="credit_limit_amount"', false);
        $this->assertMatchesRegularExpression(
            '/name="is_b2c"[^>]*\bchecked\b/',
            $response->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/name="is_b2b"[^>]*\bchecked\b/',
            $response->getContent()
        );
    }

    public function test_customer_index_search_filters_by_name_and_mobile(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $match = PharmacyCustomer::query()->create([
            'name' => 'Searchable Alpha '.uniqid(),
            'mobile' => '9000011111',
            'place' => 'Kollam',
            'old_balance' => 1250.5,
        ]);
        $other = PharmacyCustomer::query()->create([
            'name' => 'Other Beta '.uniqid(),
            'mobile' => '9000022222',
            'place' => 'Trivandrum',
            'old_balance' => 0,
        ]);

        $list = $this->get(route('masters.customers.index'));
        $list->assertOk();
        $list->assertSee('name="q"', false);
        $list->assertSee('Search');
        $list->assertSee('customer-list-search', false);
        $list->assertSee('>Old Balance</th>', false);

        $byName = $this->get(route('masters.customers.index', ['q' => $match->name]));
        $byName->assertOk();
        $byName->assertSee($match->name);
        $byName->assertDontSee($other->name);
        $byName->assertSee('value="'.$match->name.'"', false);
        $byName->assertSee('>Old Balance</th>', false);
        $byName->assertSee('1250.50', false);

        $byMobile = $this->get(route('masters.customers.index', ['q' => '9000011111']));
        $byMobile->assertOk();
        $byMobile->assertSee($match->name);
        $byMobile->assertDontSee($other->name);
    }

    public function test_add_credit_increases_limit_and_remaining(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Top Up Customer',
            'is_credit_customer' => true,
            'credit_limit' => 10,
            'credit_limit_amount' => 10,
            'credit_remaining_amount' => 10,
            'credit_used_amount' => 0,
        ]);

        $response = $this->put(route('masters.customers.update', $customer), [
            'name' => 'Top Up Customer',
            'is_credit_customer' => '1',
            'credit_limit_amount' => 10,
            'credit_remaining_amount' => 10,
            'credit_add_amount' => 100,
            'credit_limit_days' => 30,
            'old_balance' => 0,
        ]);

        $response->assertRedirect(route('masters.customers.index'));

        $customer->refresh();
        $this->assertSame(110.0, (float) $customer->credit_limit_amount);
        $this->assertSame(110.0, (float) $customer->credit_remaining_amount);
        $this->assertTrue((bool) $customer->is_credit_customer);
    }

    public function test_add_credit_after_usage_sets_remaining_to_limit_minus_used(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Used Then Top Up',
            'is_credit_customer' => true,
            'credit_limit' => 50,
            'credit_limit_amount' => 50,
            'credit_remaining_amount' => 0,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'USED-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 50,
            'balance' => 50,
            'is_credit_customer' => true,
        ]);

        $response = $this->put(route('masters.customers.update', $customer), [
            'name' => 'Used Then Top Up',
            'is_credit_customer' => '1',
            'credit_limit_amount' => 50,
            'credit_remaining_amount' => 0,
            'credit_add_amount' => 100,
            'credit_limit_days' => 0,
            'old_balance' => 0,
        ]);

        $response->assertRedirect(route('masters.customers.index'));

        $customer->refresh();
        // Limit 50 + 100 = 150; Remaining = 150 − Used 50 = 100 (not 150).
        $this->assertSame(150.0, (float) $customer->credit_limit_amount);
        $this->assertSame(50.0, (float) $customer->credit_used_amount);
        $this->assertSame(100.0, (float) $customer->credit_remaining_amount);
    }

    public function test_cancelling_credit_invoice_releases_credit_for_rebill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cancel Rebill Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 600,
            'credit_limit_amount' => 600,
            'credit_remaining_amount' => 600,
            'credit_used_amount' => 0,
        ]);

        $group = PharmacyGroup::query()->create(['name' => 'CR Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'CR Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CR Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CR Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CR Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $responsible = PharmacyResponsible::query()->create(['name' => 'CR Resp '.uniqid()]);

        $payload = static fn (float $mrp, float $qty): array => [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'qty' => $qty,
                'mrp' => $mrp,
                'discount_percent' => 0,
                'tax_percent' => 0,
                'unit_p' => $mrp,
                'unit_tp' => $mrp,
                'tax_amt' => 0,
                'total' => $mrp * $qty,
            ]],
        ];

        $first = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $this->put(route('customer-invoices.update', $first), $payload(300, 1))
            ->assertRedirect(route('customer-invoices.edit', $first));

        $second = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $this->put(route('customer-invoices.update', $second), $payload(300, 1))
            ->assertRedirect(route('customer-invoices.edit', $second));

        $customer->refresh();
        $this->assertSame(600.0, (float) $customer->credit_used_amount);

        $this->post(route('customer-invoices.cancel', $second), ['password' => 'staff123'])
            ->assertRedirect(route('customer-invoices.index'));

        $customer->refresh();
        $this->assertSame(300.0, (float) $customer->credit_used_amount);
        $this->assertSame(300.0, (float) $customer->credit_remaining_amount);

        // Rebill must not be blocked by the cancelled bill's amount.
        $third = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $this->put(route('customer-invoices.update', $third), $payload(300, 1))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('customer-invoices.edit', $third));

        $customer->refresh();
        $this->assertSame(600.0, (float) $customer->credit_used_amount);
        $this->assertSame(0.0, $customer->effectiveCreditRemaining());
    }

    public function test_paid_credit_invoice_releases_credit_for_next_bill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Paid Release Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 400,
            'credit_limit_amount' => 400,
            'credit_remaining_amount' => 400,
            'credit_used_amount' => 0,
        ]);

        $group = PharmacyGroup::query()->create(['name' => 'PR Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'PR Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'PR Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'PR Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'PR Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $responsible = PharmacyResponsible::query()->create(['name' => 'PR Resp '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 300,
                'discount_percent' => 0,
                'tax_percent' => 0,
                'unit_p' => 300,
                'unit_tp' => 300,
                'tax_amt' => 0,
                'total' => 300,
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $customer->refresh();
        $this->assertSame(300.0, (float) $customer->credit_used_amount);
        $this->assertSame(100.0, (float) $customer->credit_remaining_amount);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 300,
            'payment_mode' => 'cash',
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame(0.0, $customer->effectiveCreditUsed());
        $this->assertSame(400.0, $customer->effectiveCreditRemaining());
        $this->assertSame(0.0, (float) $customer->credit_used_amount);
        $this->assertSame(400.0, (float) $customer->credit_remaining_amount);
    }

    public function test_credit_invoice_blocked_when_total_exceeds_remaining(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Limit Customer',
            'is_credit_customer' => true,
            'credit_limit' => 100,
            'credit_limit_amount' => 100,
            'credit_remaining_amount' => 100,
            'credit_used_amount' => 0,
        ]);

        $group = PharmacyGroup::query()->create([
            'name' => 'Credit Line Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Credit Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Credit Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Credit Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Credit Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Credit Resp '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'pharmacy_customer_id' => $customer->id,
                'responsible_person_id' => $responsible->id,
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'expense' => 0,
                'expense_amt' => 0,
                'lines' => [
                    [
                        'medicine_id' => $medicine->id,
                        'potency_id' => $potency->id,
                        'company_id' => $company->id,
                        'packing_id' => $packing->id,
                        'group_id' => $group->id,
                        'qty' => 5,
                        'mrp' => 100,
                        'discount_percent' => 0,
                        'tax_percent' => 0,
                        'unit_p' => 100,
                        'unit_tp' => 100,
                        'tax_amt' => 0,
                        'total' => 500,
                    ],
                ],
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['credit']);
    }

    public function test_customer_invoice_form_has_live_credit_warning_hooks(): void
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

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('id="credit-limit-banner"', false);
        $response->assertSee('updateCreditWarning', false);
        $response->assertSee('refreshLiveCredit', false);
        $response->assertSee('credit-snapshot', false);
        $response->assertSee('projectedRemaining', false);
        $response->assertSee('data-credit-remaining', false);
        $response->assertSee('Credit Limit Exceeded', false);
        // Line edits must project locally — refetching on every product race-breaks Used/Remaining.
        $response->assertSee('Do not re-fetch here', false);
        $response->assertSee('setCreditBannerTexts();', false);
        // Edit/rebill pages arrive with a customer already chosen — the banner must
        // load then, or the Save guard reads 0.00 and pops a false limit warning.
        $response->assertSee('if (customerField && customerField.value && !isDebitNoteForm) {', false);
    }

    public function test_saving_credit_invoice_invalidates_customer_options_cache(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cache Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 1000,
            'credit_limit_amount' => 1000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 0,
        ]);

        PharmacyMasterOptions::forgetAll();
        $cachedBefore = PharmacyMasterOptions::customers()->firstWhere('id', $customer->id);
        $this->assertNotNull($cachedBefore);
        $this->assertSame(0.0, (float) $cachedBefore->credit_used_amount);

        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Cache Credit Resp '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Cache Credit Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Cache Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Cache Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Cache Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Cache Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 250,
                'discount_percent' => 0,
                'tax_percent' => 0,
                'unit_p' => 250,
                'unit_tp' => 250,
                'tax_amt' => 0,
                'total' => 250,
            ]],
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame(250.0, (float) $customer->credit_used_amount);
        $this->assertSame(750.0, (float) $customer->credit_remaining_amount);

        $cachedAfter = PharmacyMasterOptions::customers()->firstWhere('id', $customer->id);
        $this->assertNotNull($cachedAfter);
        $this->assertSame(250.0, (float) $cachedAfter->credit_used_amount);
        $this->assertSame(750.0, (float) $cachedAfter->credit_remaining_amount);
    }

    public function test_credit_snapshot_returns_limit_minus_used(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Snapshot Customer',
            'is_credit_customer' => true,
            'credit_limit' => 150,
            'credit_limit_amount' => 150,
            'credit_remaining_amount' => 150,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'SNAP-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 50,
            'balance' => 50,
            'is_credit_customer' => true,
        ]);

        $response = $this->getJson(route('masters.customers.credit-snapshot', $customer));
        $response->assertOk();
        $response->assertJsonPath('credit_limit', 150);
        $response->assertJsonPath('credit_used', 50);
        $response->assertJsonPath('credit_remaining', 100);
    }

    public function test_customer_edit_used_and_remaining_include_draft_credit_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Draft Exposure Customer',
            'is_credit_customer' => true,
            'credit_limit' => 1100,
            'credit_limit_amount' => 1100,
            'credit_remaining_amount' => 1100,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 1000,
            'balance' => 1000,
        ]);

        $customer->syncCreditCountersFromInvoices();

        $this->assertSame(1000.0, $customer->fresh()->effectiveCreditUsed());
        $this->assertSame(100.0, $customer->fresh()->effectiveCreditRemaining());
        $this->assertSame(1000.0, (float) $customer->fresh()->credit_used_amount);
        $this->assertSame(100.0, (float) $customer->fresh()->credit_remaining_amount);

        $response = $this->get(route('masters.customers.edit', $customer));
        $response->assertOk();
        $response->assertSee('value="1000.00"', false);
        $response->assertSee('value="100.00"', false);
        $response->assertSee('open draft/holding credit bills', false);

        $snapshot = $this->getJson(route('masters.customers.credit-snapshot', $customer));
        $snapshot->assertOk();
        $snapshot->assertJsonPath('credit_used', 1000);
        $snapshot->assertJsonPath('credit_remaining', 100);
    }

    public function test_saving_credit_invoice_deducts_and_stacks_on_customer_credit_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Stack Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 2000,
            'credit_limit_amount' => 2000,
            'credit_remaining_amount' => 2000,
            'credit_used_amount' => 0,
        ]);

        $group = PharmacyGroup::query()->create([
            'name' => 'Stack Credit Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Stack Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Stack Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Stack Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Stack Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Stack Resp '.uniqid(),
        ]);

        $line = static fn (float $mrp, float $qty): array => [
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'qty' => $qty,
            'mrp' => $mrp,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'unit_p' => $mrp,
            'unit_tp' => $mrp,
            'tax_amt' => 0,
            'total' => $mrp * $qty,
        ];

        $first = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $first), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [$line(100, 5)],
        ])->assertRedirect(route('customer-invoices.edit', $first));

        $customer->refresh();
        $this->assertSame(500.0, (float) $customer->credit_used_amount);
        $this->assertSame(1500.0, (float) $customer->credit_remaining_amount);

        $second = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $second), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [$line(100, 3)],
        ])->assertRedirect(route('customer-invoices.edit', $second));

        $customer->refresh();
        $this->assertSame(800.0, (float) $customer->credit_used_amount);
        $this->assertSame(1200.0, (float) $customer->credit_remaining_amount);

        $edit = $this->get(route('masters.customers.edit', $customer));
        $edit->assertOk();
        $edit->assertSee('value="800.00"', false);
        $edit->assertSee('value="1200.00"', false);
    }

    public function test_moved_to_holding_credit_invoice_still_reserves_credit_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Holding Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 1000,
            'credit_limit_amount' => 1000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'HOLD-CR-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'total' => 400,
            'balance' => 400,
        ]);

        $customer->syncCreditCountersFromInvoices();

        $this->assertSame(400.0, $customer->fresh()->effectiveCreditUsed());
        $this->assertSame(600.0, $customer->fresh()->effectiveCreditRemaining());
        $this->assertSame(400.0, (float) $customer->fresh()->credit_used_amount);
        $this->assertSame(600.0, (float) $customer->fresh()->credit_remaining_amount);
    }

    public function test_payment_confirm_updates_customer_remaining_exactly(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Pay Remaining Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 2000,
            'credit_limit_amount' => 2000,
            'credit_remaining_amount' => 2000,
            'credit_used_amount' => 0,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'PAYREM-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 1320,
            'balance' => 1320,
            'is_credit_customer' => true,
        ]);

        $customer->syncCreditCountersFromInvoices();
        $this->assertSame(1320.0, (float) $customer->fresh()->credit_used_amount);
        $this->assertSame(680.0, (float) $customer->fresh()->credit_remaining_amount);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/REM-FULL',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 1320,
            'state' => 'draft',
        ]);

        $allocation = app(PaymentAllocationService::class);
        $allocation->markPaid($payment);
        $allocation->confirm($payment->fresh());

        $customer->refresh();
        $invoice->refresh();
        $this->assertSame(0.0, (float) $invoice->balance);
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertSame(0.0, (float) $customer->credit_used_amount);
        $this->assertSame(2000.0, (float) $customer->credit_remaining_amount);
        $this->assertSame(2000.0, $customer->effectiveCreditRemaining());

        $edit = $this->get(route('masters.customers.edit', $customer));
        $edit->assertOk();
        $edit->assertSee('value="0.00"', false);
        $edit->assertSee('value="2000.00"', false);
    }

    public function test_customer_edit_used_and_remaining_reflect_posted_credit_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Posted Exposure Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 2000,
            'credit_limit_amount' => 2000,
            'credit_remaining_amount' => 2000,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'A-POST-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 1320,
            'balance' => 1320,
            'is_credit_customer' => true,
        ]);

        $this->assertSame(1320.0, $customer->fresh()->effectiveCreditUsed());
        $this->assertSame(680.0, $customer->fresh()->effectiveCreditRemaining());

        $response = $this->get(route('masters.customers.edit', $customer));
        $response->assertOk();
        $response->assertSee('value="1320.00"', false);
        $response->assertSee('value="680.00"', false);

        $snapshot = $this->getJson(route('masters.customers.credit-snapshot', $customer));
        $snapshot->assertOk();
        $snapshot->assertJsonPath('credit_used', 1320);
        $snapshot->assertJsonPath('credit_remaining', 680);
    }

    public function test_cancelled_invoice_with_stale_draft_status_does_not_consume_credit(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Stale Cancel Credit '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 5000,
            'credit_used_amount' => 0,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'STALE-CAN-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'cancelled',
            'status' => 'draft',
            'payment_state' => 'cancelled',
            'total' => 900,
            'balance' => 0,
            'is_credit_customer' => true,
        ]);

        $customer->syncCreditCountersFromInvoices();

        $this->assertSame(0.0, (float) $customer->fresh()->credit_used_amount);
        $this->assertSame(5000.0, (float) $customer->fresh()->credit_remaining_amount);
        $this->assertSame(0.0, $customer->fresh()->effectiveCreditUsed());
        $this->assertSame(5000.0, $customer->fresh()->effectiveCreditRemaining());
    }

    public function test_cancelling_two_credit_invoices_resets_limit_for_rebill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Rebill Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 1000,
            'credit_limit_amount' => 1000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 0,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Rebill Resp '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Rebill Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Rebill Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Rebill Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Rebill Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Rebill Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
        ]);

        $first = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 600,
            'balance' => 600,
            'is_credit_customer' => true,
        ]);
        $second = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 600,
            'balance' => 600,
            'is_credit_customer' => true,
        ]);

        $customer->syncCreditCountersFromInvoices();
        $this->assertSame(1200.0, (float) $customer->fresh()->credit_used_amount);

        $this->post(route('customer-invoices.cancel', $first), [
            'password' => 'staff123',
        ])->assertRedirect();
        $this->post(route('customer-invoices.cancel', $second), [
            'password' => 'staff123',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame('cancelled', $first->fresh()->state);
        $this->assertSame('cancelled', $second->fresh()->state);
        $this->assertSame(0.0, (float) $customer->credit_used_amount);
        $this->assertSame(1000.0, (float) $customer->credit_remaining_amount);

        $snapshot = $this->getJson(route('masters.customers.credit-snapshot', $customer));
        $snapshot->assertOk();
        $snapshot->assertJsonPath('credit_used', 0);
        $snapshot->assertJsonPath('credit_remaining', 1000);

        $rebill = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $rebill), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 600,
                'discount_percent' => 0,
                'tax_percent' => 0,
                'unit_p' => 600,
                'unit_tp' => 600,
                'tax_amt' => 0,
                'total' => 600,
            ]],
        ])->assertRedirect(route('customer-invoices.edit', $rebill))
            ->assertSessionDoesntHaveErrors(['credit']);

        $customer->refresh();
        $this->assertSame(600.0, (float) $customer->credit_used_amount);
        $this->assertSame(400.0, (float) $customer->credit_remaining_amount);
    }

    public function test_discard_draft_credit_invoice_releases_credit_used(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Discard Credit Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 800,
            'credit_limit_amount' => 800,
            'credit_remaining_amount' => 800,
            'credit_used_amount' => 0,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 250,
            'balance' => 250,
        ]);

        $customer->syncCreditCountersFromInvoices();
        $this->assertSame(250.0, (float) $customer->fresh()->credit_used_amount);

        $this->postJson(route('customer-invoices.discard', $invoice), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $customer->refresh();
        $this->assertSame(0.0, (float) $customer->credit_used_amount);
        $this->assertSame(800.0, (float) $customer->credit_remaining_amount);
    }

    public function test_customer_options_exclude_current_invoice_from_used(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Options Except Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 1000,
            'credit_limit_amount' => 1000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 0,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 400,
            'balance' => 400,
        ]);

        $customer->syncCreditCountersFromInvoices();

        $inclusive = $this->getJson(route('masters.customers.options'));
        $inclusive->assertOk();
        $inclusiveRow = collect($inclusive->json('customers'))->firstWhere('id', $customer->id);
        $this->assertNotNull($inclusiveRow);
        $this->assertSame(400.0, (float) $inclusiveRow['credit_used']);
        $this->assertSame(600.0, (float) $inclusiveRow['credit_remaining']);

        $except = $this->getJson(route('masters.customers.options', [
            'except_invoice' => $invoice->id,
        ]));
        $except->assertOk();
        $exceptRow = collect($except->json('customers'))->firstWhere('id', $customer->id);
        $this->assertNotNull($exceptRow);
        $this->assertSame(0.0, (float) $exceptRow['credit_used']);
        $this->assertSame(1000.0, (float) $exceptRow['credit_remaining']);
    }
}
