<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class MasterInvoiceLineLinkTest extends TestCase
{
    public function test_master_values_appear_on_customer_and_supplier_invoice_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Master Link Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Master Link Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Master Link Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Master Link Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Master Link Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Master Link Medicine '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_sold' => true,
            'can_be_purchased' => true,
            'is_available' => true,
        ]);

        $customerInvoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $supplierInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => PharmacySupplier::query()->value('id'),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $customerForm = $this->get(route('customer-invoices.edit', $customerInvoice));
        $customerForm->assertOk();
        $customerForm->assertSee($medicine->name);
        $customerForm->assertSee($potency->name);
        $customerForm->assertSee($packing->name);
        $customerForm->assertSee($company->name);
        $customerForm->assertSee($group->name);
        $customerForm->assertSee($rack->name);
        $customerForm->assertSee('data-group-id="'.$group->id.'"', false);
        $customerForm->assertSee('applyMedicineMasterDefaults', false);
        $customerForm->assertSee('applyGroupProductLink', false);
        $customerForm->assertSee('resolveLineGroupTaxAndHsn', false);
        $customerForm->assertSee('findMedicineSeedLink', false);
        $customerForm->assertSee('seedFromMedicine', false);
        $customerForm->assertSee('groupProductLinks', false);
        $customerForm->assertSee('groupPotencyLinks', false);
        $customerForm->assertSee('groupHsns', false);
        $customerForm->assertSee('groupTaxes', false);
        $customerForm->assertSee('applyResolvedTaxHsn', false);
        $customerForm->assertSee('js-line-required', false);
        $customerForm->assertSee('data-required-label="Group"', false);

        $supplierForm = $this->get(route('supplier-invoices.edit', $supplierInvoice));
        $supplierForm->assertOk();
        $supplierForm->assertSee($medicine->name);
        $supplierForm->assertSee($potency->name);
        $supplierForm->assertSee($packing->name);
        $supplierForm->assertSee($company->name);
        $supplierForm->assertSee($group->name);
        $supplierForm->assertSee($rack->name);
        $supplierForm->assertSee('data-group-id="'.$group->id.'"', false);
        $supplierForm->assertSee('applyMedicineMasterDefaults', false);
        $supplierForm->assertSee('applyGroupProductLink', false);
        $supplierForm->assertSee('resolveLineGroupTaxAndHsn', false);
        $supplierForm->assertSee('findMedicineSeedLink', false);
        $supplierForm->assertSee('seedFromMedicine', false);
        $supplierForm->assertSee('groupProductLinks', false);
        $supplierForm->assertSee('groupPotencyLinks', false);
        $supplierForm->assertSee('groupHsns', false);
        $supplierForm->assertSee('groupTaxes', false);
        $supplierForm->assertSee('applyResolvedTaxHsn', false);
        $supplierForm->assertSee('js-line-hsn', false);
        $supplierForm->assertSee('>HSN</th>', false);
    }
}
