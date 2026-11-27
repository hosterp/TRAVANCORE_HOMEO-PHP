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
use Tests\TestCase;

class QuotationFormTest extends TestCase
{
    public function test_quotation_create_assigns_number_and_opens_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('quotations.create'));
        $invoice = CustomerInvoice::query()->where('is_quotation_invoice', true)->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}$/', (string) $invoice->invoice_number);
        $response->assertRedirect(route('quotations.edit', $invoice));

        $this->get(route('quotations.edit', $invoice))
            ->assertOk()
            ->assertSee('cci-back-btn', false)
            ->assertSee('>Back</a>', false)
            ->assertSee(route('quotations.index'), false)
            ->assertSee('QUOTATION')
            ->assertSee($invoice->invoice_number)
            ->assertSee('Draft')
            ->assertSee('Open')
            ->assertSee('Customer')
            ->assertSee('Phone No')
            ->assertSee('Payment Mode')
            ->assertSee('Responsible')
            ->assertSee('Doctor')
            ->assertSee('GST MINUS')
            ->assertSee('Address')
            ->assertSee('Import to Invoice')
            ->assertSee('Back to Cash/Credit')
            ->assertSee('id="hold-bill-picker"', false)
            ->assertSee('id="customer-invoice-picker"', false)
            ->assertSee('data-caption="Select Hold Bill"', false)
            ->assertSee('data-caption="Select Customer Invoice"', false)
            ->assertDontSee('id="select-hold-bill-search"', false)
            ->assertDontSee('id="select-customer-invoice-search"', false)
            ->assertSee('Search Stock')
            ->assertSee('Delete Line')
            ->assertSee('Scan QR')
            ->assertSee('Add a line')
            ->assertSee('Discount Category')
            ->assertSee('Subtotal')
            ->assertSee('Expense')
            ->assertDontSee('Expiry Medicine')
            ->assertDontSee('id="product-search-enabled"', false)
            ->assertDontSee('Billed By')
            ->assertDontSee('Verified By')
            ->assertDontSee('E WayReport')
            ->assertSee('summary-subtotal', false);
    }

    public function test_quotation_save_persists_customer_and_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Quote Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'QT Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'QT Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'QT Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'QT Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'AD LIV '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
        ]);

        $this->put(route('quotations.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'lines' => [
                [
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'batch' => 'WEE',
                    'mfg' => '1/12/2022',
                    'qty' => 1,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'hsn' => '3004',
                ],
            ],
        ])->assertRedirect(route('quotations.edit', $invoice));

        $invoice->refresh()->load('lines');
        $this->assertSame($customer->id, (int) $invoice->pharmacy_customer_id);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame(100.0, (float) $invoice->total);
        $this->assertSame(95.24, (float) $invoice->subtotal);
        $this->assertSame(4.76, (float) $invoice->tax_total);
    }

    public function test_quotation_import_to_invoice_creates_customer_bill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Import Quote Customer '.uniqid(),
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Imp QT Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Imp QT Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Imp QT Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Imp QT Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Import Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $quotation = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $quotation->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'WEE',
            'qty' => 1,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'hsn' => '3004',
        ]);

        $response = $this->post(route('quotations.import-to-invoice', $quotation));
        $invoice = CustomerInvoice::query()
            ->where('is_quotation_invoice', false)
            ->where('pharmacy_customer_id', $customer->id)
            ->where('id', '!=', $quotation->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('customer-invoices.edit', $invoice));

        $invoice->load('lines');
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertFalse((bool) $invoice->is_quotation_invoice);

        $quotation->refresh();
        $this->assertSame('open', $quotation->state);
        $this->assertTrue((bool) $quotation->quotation_is_open);
    }

    public function test_quotations_menu_opens_list(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('invoices.quotation.index'))
            ->assertOk()
            ->assertSee('Quotations')
            ->assertSee('New Quotation');
    }
}
