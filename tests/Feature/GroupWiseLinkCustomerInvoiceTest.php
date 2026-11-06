<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyGroupPotencyLink;
use App\Models\PharmacyGroupProductLink;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GroupWiseLinkCustomerInvoiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_invoice_does_not_set_group_from_product_alone_without_link_match(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'CI Med Alone '.uniqid(),
            'hsn' => '30049099',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CI Med Alone Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CI Med Alone Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CI Med Alone Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CI Med Alone Co '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                // Product has a group configured, but no matching Group Link combination.
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'qty' => 1,
                'mrp' => 80,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertSessionHasErrors(['lines.0.group_id']);
        $this->assertSame(0, $invoice->fresh('lines')->lines->count());
    }

    public function test_customer_invoice_form_embeds_group_wise_link_payload(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'CI GWL Form '.uniqid(),
            'hsn' => '4010',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CI GWL Form Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CI GWL Form Pot '.uniqid()]);
        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'tax' => 18,
            'hsn' => '4011',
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
        $response->assertSee('groupProductLinks', false);
        $response->assertSee('groupPotencyLinks', false);
        $response->assertSee('groupTaxes', false);
        $response->assertSee('groupHsns', false);
        $response->assertSee('applyResolvedTaxHsn', false);
        $response->assertSee('resolveLineGroupTaxAndHsn', false);
        $response->assertSee('bindGroupTaxResolvers', false);
        $response->assertSee('"medicine_id":'.$medicine->id, false);
        $response->assertSee('"tax":18', false);
        $response->assertSee('"hsn":"4011"', false);
        $response->assertSee('data-group-id="'.$group->id.'"', false);
        $response->assertSee('Product alone must not set Group', false);
        $response->assertSee('Cross-check only after Potency + Pack + Company', false);
        $response->assertSee('Same gate for product-wise and potency-wise', false);
    }

    public function test_customer_invoice_save_auto_fills_group_tax_hsn_from_group_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'CI GWL Save '.uniqid(),
            'hsn' => '4020',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CI GWL Save Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CI GWL Save Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CI GWL Save Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CI GWL Save Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 18,
            'hsn' => '4021',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                // Intentionally omit group / tax / hsn — server resolves from Group Link.
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'qty' => 2,
                'mrp' => 100,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(18.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('4021', $line->hsn);
    }

    public function test_customer_invoice_save_falls_back_to_group_header_tax_hsn(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'CI GWL Header '.uniqid(),
            'hsn' => '45645',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CI GWL Header Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CI GWL Header Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CI GWL Header Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CI GWL Header Co '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => $group->id,
                'tax_percent' => '',
                'hsn' => '',
                'qty' => 1,
                'mrp' => 50,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(12.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('45645', $line->hsn);
    }

    public function test_ftc_522_potency_link_without_tax_hsn_uses_group_defaults_on_customer_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'FTC522 '.uniqid(),
            'hsn' => '30049011',
            'type' => 'rate',
            'tax' => 18,
        ]);
        // Product is not group-linked — only Potency Link drives Group/Tax/HSN.
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'FTC522 Med '.uniqid(),
            'pharmacy_group_id' => null,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'FTC522 Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'FTC522 Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'FTC522 Co '.uniqid()]);

        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 0,
            'hsn' => null,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'qty' => 1,
                'mrp' => 50,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(18.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('30049011', $line->hsn);
    }

    public function test_customer_invoice_save_auto_fills_from_potency_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'CI GWL Pot Save '.uniqid(),
            'hsn' => '4060',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'CI GWL Pot Save Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'CI GWL Pot Save Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'CI GWL Pot Save Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'CI GWL Pot Save Co '.uniqid()]);

        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 18,
            'hsn' => '4061',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'qty' => 2,
                'mrp' => 100,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(18.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('4061', $line->hsn);
    }
}
