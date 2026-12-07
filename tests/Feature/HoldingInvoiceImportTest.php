<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HoldingInvoiceImportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_form_shows_import_to_invoice_beside_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold Import UI '.uniqid(),
        ]);
        $holding = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $this->get(route('holding-invoices.edit', $holding))
            ->assertOk()
            ->assertSee('Import to Invoice')
            ->assertSee('btn-holding-import-to-invoice', false)
            ->assertSee('js-open-holding-import-wizard', false)
            ->assertSee(route('holding-invoices.import-to-invoice', $holding), false);
    }

    public function test_import_holding_creates_customer_invoice_and_marks_moved(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold Import Cust '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Hold Imp Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Hold Imp Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Hold Imp Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Hold Imp Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Imp Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $holding = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $holding->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'HIMP1',
            'qty' => 2,
            'mrp' => 50,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'hsn' => '3004',
        ]);

        $response = $this->post(route('holding-invoices.import-to-invoice', $holding), [
            'password' => 'staff123',
        ]);

        $invoice = CustomerInvoice::query()
            ->where('is_holding_invoice', false)
            ->where('pharmacy_customer_id', $customer->id)
            ->where('id', '!=', $holding->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('customer-invoices.edit', $invoice));

        $invoice->load('lines');
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertFalse((bool) $invoice->is_holding_invoice);

        $holding->refresh();
        $this->assertSame('moved', $holding->state);
        $this->assertFalse((bool) $holding->holding_is_open);
        $this->assertTrue((bool) $holding->is_holding_invoice);
        $this->assertSame($invoice->id, (int) $holding->movedToCustomerInvoice?->id);

        // The moved holding bill stays on record, linked to the new invoice and read-only.
        $holdingIndex = $this->get(route('holding-invoices.index'));
        $holdingIndex->assertOk();
        $holdingIndex->assertSee('Moved to Customer Invoice');
        $holdingIndex->assertSee($invoice->displayNumber(), false);

        $holdingPage = $this->get(route('holding-invoices.edit', $holding));
        $holdingPage->assertOk();
        $holdingPage->assertSee('data-paid-readonly="1"', false);
        $holdingPage->assertSee('Moved to Customer Invoice');
        $holdingPage->assertDontSee('id="btn-save-invoice"', false);
        $holdingPage->assertDontSee('id="btn-holding-import-to-invoice"', false);
        $holdingPage->assertDontSee('id="btn-cancel-invoice"', false);
    }
}
