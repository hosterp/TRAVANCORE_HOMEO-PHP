<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyGroupPotencyLink;
use App\Models\PharmacyGroupProductLink;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Pharmacy\GroupWiseLinkResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GroupWiseLinkSupplierInvoiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_resolver_fills_group_tax_and_hsn_from_product_link(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Group '.uniqid(),
            'hsn' => '3005',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'can_be_sold' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 18,
            'hsn' => '3004',
        ]);

        $resolved = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
            $packing->id,
            $company->id,
        );

        $this->assertSame($group->id, $resolved['group_id']);
        $this->assertSame(18.0, $resolved['tax']);
        $this->assertSame('3004', $resolved['hsn']);
    }

    public function test_resolver_falls_back_to_group_header_when_link_tax_hsn_blank(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Header '.uniqid(),
            'hsn' => '3006',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Header Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Header Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Header Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Header Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 0,
            'hsn' => null,
        ]);

        $resolved = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
            $packing->id,
            $company->id,
        );

        $this->assertSame($group->id, $resolved['group_id']);
        $this->assertSame(5.0, $resolved['tax']);
        $this->assertSame('3006', $resolved['hsn']);
    }

    public function test_resolver_does_not_use_group_from_medicine_alone_without_link_or_explicit_group(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Header Only '.uniqid(),
            'hsn' => '3025',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Header Only Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);

        $resolved = app(GroupWiseLinkResolver::class)->resolve($medicine->id);

        $this->assertNull($resolved['group_id']);
        $this->assertNull($resolved['tax']);
        $this->assertNull($resolved['hsn']);

        $explicit = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            preferredGroupId: $group->id,
        );
        $this->assertSame($group->id, $explicit['group_id']);
        $this->assertSame(12.0, $explicit['tax']);
        $this->assertSame('3025', $explicit['hsn']);
    }

    public function test_resolver_uses_header_until_medicine_only_link_combination_complete(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Combo Wait '.uniqid(),
            'hsn' => '3026',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Combo Wait Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Combo Wait Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Combo Wait Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Combo Wait Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => null,
            'packing_id' => null,
            'company_id' => null,
            'tax' => 18,
            'hsn' => '3027',
        ]);

        // Incomplete line → no Group/Tax/HSN until Potency + Pack + Company are entered.
        $incomplete = app(GroupWiseLinkResolver::class)->resolve($medicine->id);
        $this->assertNull($incomplete['group_id']);
        $this->assertNull($incomplete['tax']);
        $this->assertNull($incomplete['hsn']);

        $complete = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
            $packing->id,
            $company->id,
        );
        $this->assertSame($group->id, $complete['group_id']);
        $this->assertSame(18.0, $complete['tax']);
        $this->assertSame('3027', $complete['hsn']);
    }

    public function test_ftc_177_1_blank_link_tax_hsn_uses_group_defaults_on_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'FTC177.1 '.uniqid(),
            'hsn' => '30049099',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'FTC177.1 Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'FTC177.1 Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'FTC177.1 Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'FTC177.1 Co '.uniqid()]);

        // Group wise linking without tax/HSN on the add-a-line row.
        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 0,
            'hsn' => null,
        ]);

        $supplier = PharmacySupplier::query()->create(['name' => 'FTC177.1 Sup '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        // Full combination entered — Group Link match fills Group; blank link tax/HSN
        // falls back to group header defaults (same as Customer Invoice).
        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'FTC177-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'mrp' => 100,
                'received_qty' => 1,
                'ordered_qty' => 1,
                'free_qty' => 0,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertSame($potency->id, (int) $line->potency_id);
        $this->assertSame($packing->id, (int) $line->packing_id);
        $this->assertSame($company->id, (int) $line->company_id);
        $this->assertEqualsWithDelta(12.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('30049099', $line->hsn);
    }

    public function test_resolver_fills_from_potency_link_when_no_product_link(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Pot Only '.uniqid(),
            'hsn' => '3030',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Pot Only Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Pot Only Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Pot Only Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Pot Only Co '.uniqid()]);

        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 18,
            'hsn' => '3031',
        ]);

        // Potency alone must not fill — same gate as product-wise Group Link.
        $incomplete = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
        );
        $this->assertNull($incomplete['group_id']);
        $this->assertNull($incomplete['tax']);
        $this->assertNull($incomplete['hsn']);

        $resolved = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
            $packing->id,
            $company->id,
        );

        $this->assertSame($group->id, $resolved['group_id']);
        $this->assertSame(18.0, $resolved['tax']);
        $this->assertSame('3031', $resolved['hsn']);
    }

    public function test_resolver_uses_potency_link_when_product_link_tax_hsn_blank(): void
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Pot Fallback '.uniqid(),
            'hsn' => '3040',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Pot Fallback Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Pot Fallback Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Pot Fallback Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Pot Fallback Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 0,
            'hsn' => null,
        ]);
        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 12,
            'hsn' => '3041',
        ]);

        $resolved = app(GroupWiseLinkResolver::class)->resolve(
            $medicine->id,
            $potency->id,
            $packing->id,
            $company->id,
        );

        $this->assertSame($group->id, $resolved['group_id']);
        $this->assertSame(12.0, $resolved['tax']);
        $this->assertSame('3041', $resolved['hsn']);
    }

    public function test_ftc_522_potency_link_without_tax_hsn_uses_group_defaults_on_supplier_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'FTC522 SI '.uniqid(),
            'hsn' => '30049022',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'FTC522 SI Med '.uniqid(),
            'pharmacy_group_id' => null,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'FTC522 SI Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'FTC522 SI Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'FTC522 SI Co '.uniqid()]);

        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 0,
            'hsn' => null,
        ]);

        $supplier = PharmacySupplier::query()->create(['name' => 'FTC522 SI Sup '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'FTC522-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'mrp' => 100,
                'received_qty' => 1,
                'ordered_qty' => 1,
                'free_qty' => 0,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(12.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('30049022', $line->hsn);
    }

    public function test_supplier_invoice_save_auto_fills_from_potency_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'GWL SI Pot Save '.uniqid(),
            'hsn' => '3050',
            'type' => 'rate',
            'tax' => 5,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL SI Pot Save Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL SI Pot Save Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL SI Pot Save Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL SI Pot Save Co '.uniqid()]);

        PharmacyGroupPotencyLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'potency_id' => $potency->id,
            'tax' => 18,
            'hsn' => '3051',
        ]);

        $supplier = PharmacySupplier::query()->create(['name' => 'GWL SI Pot Sup '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'GWL-POT-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'packing_id' => $packing->id,
                'company_id' => $company->id,
                'group_id' => '',
                'tax_percent' => '',
                'hsn' => '',
                'mrp' => 100,
                'received_qty' => 2,
                'ordered_qty' => 2,
                'free_qty' => 0,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(18.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('3051', $line->hsn);
    }

    public function test_supplier_invoice_form_embeds_group_wise_link_payload(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Form '.uniqid(),
            'hsn' => '3010',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Form Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Form Pot '.uniqid()]);
        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'tax' => 18,
            'hsn' => '3011',
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => PharmacySupplier::query()->create(['name' => 'GWL Sup '.uniqid()])->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('groupProductLinks', false);
        $response->assertSee('groupPotencyLinks', false);
        $response->assertSee('groupTaxes', false);
        $response->assertSee('groupHsns', false);
        $response->assertSee('applyResolvedTaxHsn', false);
        $response->assertSee('syncSelectCombobox', false);
        $response->assertSee('"medicine_id":'.$medicine->id, false);
        $response->assertSee('"tax":18', false);
        $response->assertSee('"hsn":"3011"', false);
        $response->assertSee('data-group-id="'.$group->id.'"', false);
        $response->assertSee('Product alone must not set Group', false);
        $response->assertSee('Cross-check only after Potency + Pack + Company', false);
        $response->assertSee('Same gate for product-wise and potency-wise', false);
    }

    public function test_supplier_invoice_does_not_set_group_from_product_alone_without_link_match(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'SI Med Alone '.uniqid(),
            'hsn' => '3099',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'SI Med Alone Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'SI Med Alone Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'SI Med Alone Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'SI Med Alone Co '.uniqid()]);

        $supplier = PharmacySupplier::query()->create(['name' => 'SI Med Alone Sup '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'SI-ALONE-'.uniqid(),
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
                'mrp' => 80,
                'received_qty' => 1,
                'ordered_qty' => 1,
                'free_qty' => 0,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertSessionHasErrors();
        $this->assertTrue(
            $response->getSession()->has('errors')
            && (
                $response->getSession()->get('errors')->has('lines.0.group_id')
                || $response->getSession()->get('errors')->has('lines.0.group_name')
            )
        );
        $this->assertSame(0, $invoice->fresh('lines')->lines->count());
    }

    public function test_supplier_invoice_save_auto_fills_group_tax_hsn_from_group_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'GWL Save '.uniqid(),
            'hsn' => '3020',
            'type' => 'rate',
            'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'GWL Save Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'GWL Save Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'GWL Save Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'GWL Save Co '.uniqid()]);

        PharmacyGroupProductLink::query()->create([
            'pharmacy_group_id' => $group->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'tax' => 18,
            'hsn' => '3021',
        ]);

        $supplier = PharmacySupplier::query()->create(['name' => 'GWL Save Sup '.uniqid()]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'GWL-INV-'.uniqid(),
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
                'mrp' => 100,
                'received_qty' => 2,
                'ordered_qty' => 2,
                'free_qty' => 0,
                'discount_percent' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $line = $invoice->fresh('lines')->lines->first();
        $this->assertNotNull($line);
        $this->assertSame($group->id, (int) $line->group_id);
        $this->assertEqualsWithDelta(18.0, (float) $line->tax_percent, 0.01);
        $this->assertSame('3021', $line->hsn);
    }
}
