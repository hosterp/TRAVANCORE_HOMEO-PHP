<?php

namespace Tests\Feature;

use App\Models\CustomerDiscount;
use App\Models\CustomerGroupDiscount;
use App\Models\CustomerGroupDiscountLine;
use App\Models\CustomerInvoice;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use App\Services\Pharmacy\CustomerGroupDiscountResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerGroupDiscountInvoiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_resolver_matches_company_group_potency_packing_for_price_category(): void
    {
        $category = CustomerDiscount::query()->create([
            'name' => 'CGD Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'CGD Co '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CGD Group '.uniqid(),
            'type' => 'rate',
            'tax' => 12,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CGD Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CGD Pack '.uniqid()]);

        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'discount_percent' => 15,
        ]);

        $resolved = app(CustomerGroupDiscountResolver::class)->resolve(
            $category->id,
            $company->id,
            $group->id,
            $potency->id,
            $packing->id,
        );

        $this->assertSame(15.0, $resolved);
        $this->assertNull(app(CustomerGroupDiscountResolver::class)->resolve(
            $category->id,
            $company->id,
            $group->id,
            null,
            $packing->id,
        ));
    }

    public function test_resolver_applies_company_only_rule_without_group_potency_packing(): void
    {
        $category = CustomerDiscount::query()->create([
            'name' => 'CGD SBL Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'SBL '.uniqid()]);

        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => null,
            'potency_id' => null,
            'packing_id' => null,
            'discount_percent' => 5,
        ]);

        $resolver = app(CustomerGroupDiscountResolver::class);

        // Company-only rule must match even when the invoice line has no group/pack yet.
        $this->assertSame(5.0, $resolver->resolve($category->id, $company->id, null, null, null));
        $this->assertSame(5.0, $resolver->resolve($category->id, $company->id, 99, 88, 77));
        // When Discount Category is blank but only one CGD price category exists, infer it.
        $this->assertSame(5.0, $resolver->resolve(null, $company->id, null, null, null));
    }

    public function test_invoice_save_auto_fills_group_and_discount_from_matching_cgd_combination(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'CGD Combo Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'CGD Combo Co '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CGD Combo Group '.uniqid(),
            'type' => 'rate',
            'tax' => 12,
            'hsn' => '300490',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CGD Combo Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CGD Combo Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CGD Combo Med '.uniqid(),
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'discount_percent' => 12.5,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'discount_category_id' => $category->id,
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_category_id' => $category->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                // Matching CGD combination should fill Group + discount (no Group Link row).
                'group_id' => '',
                'qty' => 1,
                'mrp' => 100,
                'discount_percent' => '',
                'tax_percent' => '',
            ]],
        ])->assertRedirect();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(12.5, (float) $line->discount_percent, 0.01);
        $this->assertEqualsWithDelta(12.0, (float) $line->tax_percent, 0.01);
    }

    public function test_invoice_save_applies_company_only_discount_without_category_or_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'CGD Walkin Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'SBL Walkin '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CGD Walkin Group '.uniqid(),
            'type' => 'rate',
            'tax' => 5,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CGD Walkin Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CGD Walkin Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CGD Walkin Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'discount_percent' => 5,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 100,
                'discount_percent' => '',
                'tax_percent' => 5,
            ]],
        ])->assertRedirect();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertEqualsWithDelta(5.0, (float) $line->discount_percent, 0.01);
    }

    public function test_customer_invoice_form_embeds_customer_group_discount_payload(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'CGD Form '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'CGD Form Co '.uniqid()]);
        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'discount_percent' => 20,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('customerGroupDiscountLines', false);
        $response->assertSee('applyCustomerGroupDiscountToRow', false);
        $response->assertSee('"discount_percent":20', false);
        $response->assertSee('discount_category_id', false);
        $response->assertSee('data-discount-category-id', false);
        $response->assertSee('syncDiscountCategoryFromCustomer(loadedCustomer)', false);
    }

    public function test_saving_invoice_inherits_customer_price_category_when_blank(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'CGD Inherit '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $customer = PharmacyCustomer::query()->create([
            'name' => 'CGD Inherit Cust '.uniqid(),
            'discount_category_id' => $category->id,
            'is_b2c' => true,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'CGD Inherit Co '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'CGD Inherit Group '.uniqid(),
            'type' => 'rate',
            'tax' => 5,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CGD Inherit Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CGD Inherit Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CGD Inherit Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'discount_percent' => 18,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        // Omit discount_category_id — server should inherit from the customer.
        $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 100,
                'discount_percent' => '',
                'tax_percent' => 5,
            ]],
        ])->assertRedirect();

        $invoice->refresh()->load('lines');
        $this->assertSame($category->id, (int) $invoice->discount_category_id);
        $this->assertEqualsWithDelta(18.0, (float) $invoice->lines->first()->discount_percent, 0.01);
    }

    public function test_ftc_181_customer_invoice_autofills_line_discount_from_customer_group_discount(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'FTC181 Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $customer = PharmacyCustomer::query()->create([
            'name' => 'FTC181 Cust '.uniqid(),
            'discount_category_id' => $category->id,
            'is_b2c' => true,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'FTC181 Co '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'FTC181 Group '.uniqid(),
            'type' => 'rate',
            'tax' => 12,
            'hsn' => '3004',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'FTC181 Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'FTC181 Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'FTC181 Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);

        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'discount_percent' => 12.5,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'pharmacy_customer_id' => $customer->id,
            'discount_category_id' => $category->id,
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'discount_category_id' => $category->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'qty' => 1,
                'mrp' => 100,
                'discount_percent' => '',
                'tax_percent' => 12,
                'hsn' => '3004',
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertEqualsWithDelta(12.5, (float) $line->discount_percent, 0.01);
    }

    public function test_ftc_181_b2b_invoice_autofills_line_discount_from_customer_group_discount(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $category = CustomerDiscount::query()->create([
            'name' => 'FTC181 B2B Cat '.uniqid(),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);
        $customer = PharmacyCustomer::query()->create([
            'name' => 'FTC181 B2B Cust '.uniqid(),
            'discount_category_id' => $category->id,
            'is_b2b' => true,
        ]);
        $header = CustomerGroupDiscount::query()->create([
            'customer_discount_id' => $category->id,
        ]);
        $company = PharmacyCompany::query()->create(['name' => 'FTC181 B2B Co '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => 'FTC181 B2B Group '.uniqid(),
            'type' => 'rate',
            'tax' => 5,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'FTC181 B2B Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'FTC181 B2B Pack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'FTC181 B2B Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);

        CustomerGroupDiscountLine::query()->create([
            'customer_group_discount_id' => $header->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'discount_percent' => 8,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => true,
            'pharmacy_customer_id' => $customer->id,
            'discount_category_id' => $category->id,
        ]);

        $response = $this->put(route('b2b-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'discount_category_id' => $category->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'qty' => 2,
                'mrp' => 50,
                'discount_percent' => 0,
                'tax_percent' => 5,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertEqualsWithDelta(8.0, (float) $line->discount_percent, 0.01);
    }
}
