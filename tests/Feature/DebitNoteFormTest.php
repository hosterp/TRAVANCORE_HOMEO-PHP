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
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DebitNoteFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_debit_note_create_assigns_dr_number_and_opens_form(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('debit-notes.create'));
        $invoice = CustomerInvoice::query()->where('is_debit_note', true)->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^DR\/\d+\/\d{4}-\d{2}$/', (string) $invoice->invoice_number);
        $response->assertRedirect(route('debit-notes.edit', $invoice));

        $this->get(route('debit-notes.edit', $invoice))
            ->assertOk()
            ->assertSee('DEBIT NOTE')
            ->assertSee($invoice->invoice_number)
            ->assertSee('Draft')
            ->assertSee('Posted')
            ->assertSee('Cancelled')
            ->assertSee('Supplier')
            ->assertSee('— Select supplier —', false)
            ->assertSee('Previous Invoice')
            ->assertSee('Invoice Amt')
            ->assertSee('Delivery Date')
            ->assertSee('PO Number')
            ->assertSee('Ordered Qty')
            ->assertSee('Received Qty')
            ->assertSee('Free Qty')
            ->assertSee('Unit Price')
            ->assertSee('Type to filter…')
            ->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false)
            ->assertSee('data-create-url="'.route('masters.medicines.quick-store').'"', false)
            ->assertSee('Load Return Lines')
            ->assertSee('cci-nav-confirm-modal', false)
            ->assertSee('Save this record', false)
            ->assertSee('Discard this record', false)
            ->assertSee('No records found', false)
            ->assertSee('js-cci-nav-empty', false)
            ->assertSee('GST MINUS')
            ->assertSee('data-is-debit-note="1"', false)
            ->assertSee('loadReturnLinesFromCustomerInvoice', false)
            ->assertSee('summary-subtotal', false)
            ->assertSee('summary-tax', false)
            ->assertSee('summary-total', false);
    }

    public function test_debit_note_gst_minus_calculations_match_credit_note(): void
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'expense' => 0,
        ]);

        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 12,
            'mrp' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'unit_p' => 0,
            'unit_tp' => 0,
            'tax_amt' => 0,
            'total' => 0,
        ]);

        $recalculated = app(CustomerInvoiceService::class)->recalculate($invoice->fresh('lines'));
        $line = $recalculated->lines->first();

        $this->assertSame(1200.0, (float) $line->total);
        $this->assertSame(1142.86, (float) $recalculated->subtotal);
        $this->assertSame(57.14, (float) $recalculated->tax_total);
        $this->assertSame(1200.0, (float) $recalculated->total);
        $this->assertSame(1200.0, (float) $recalculated->balance);
    }

    public function test_debit_note_save_persists_customer_return_lines_and_totals(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'DN Return Customer '.uniqid(),
        ]);
        $sourceInvoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'status' => 'posted',
            'total' => 1200,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'DN Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'DN Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_debit_note' => true,
        ]);

        $this->put(route('debit-notes.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'source_customer_invoice_id' => $sourceInvoice->id,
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
                    'qty' => 12,
                    'mrp' => 100,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('debit-notes.edit', $invoice));

        $invoice->refresh()->load(['lines', 'customer', 'sourceCustomerInvoice']);
        $this->assertSame($customer->id, (int) $invoice->pharmacy_customer_id);
        $this->assertSame($sourceInvoice->id, (int) $invoice->source_customer_invoice_id);
        $this->assertTrue((bool) $invoice->is_debit_note);
        $this->assertFalse((bool) $invoice->is_credit_note);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame(1200.0, (float) $invoice->total);
        $this->assertSame(1142.86, (float) $invoice->subtotal);
        $this->assertSame(57.14, (float) $invoice->tax_total);
        $this->assertSame(1200.0, (float) $invoice->balance);
    }

    public function test_debit_note_loads_return_lines_from_customer_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'DN SI Customer '.uniqid(),
            'phone' => '9876543210',
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'DN SI Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'DN SI Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'DN SI Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'DN SI Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Return Cust Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $sourceInvoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'status' => 'posted',
            'phone_no' => '9876543210',
            'address' => 'Return Street 3',
            'total' => 500,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $sourceInvoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'C-RET-1',
            'mfg' => '02/2026',
            'qty' => 5,
            'mrp' => 100,
            'unit_p' => 100,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'total' => 500,
            'hsn' => '3004',
        ]);

        $options = $this->getJson(route('debit-notes.customer-invoice-options', [
            'pharmacy_customer_id' => $customer->id,
        ]));
        $options->assertOk();
        $options->assertJsonCount(1, 'invoices');
        $options->assertJsonPath('invoices.0.id', $sourceInvoice->id);

        $response = $this->getJson(route('debit-notes.customer-invoice-lines', [
            'customer_invoice_id' => $sourceInvoice->id,
        ]));
        $response->assertOk();
        $response->assertJsonPath('invoice.id', $sourceInvoice->id);
        $response->assertJsonPath('invoice.pharmacy_customer_id', $customer->id);
        $response->assertJsonPath('invoice.number', $sourceInvoice->displayNumber());
        $response->assertJsonCount(1, 'lines');
        $response->assertJsonPath('lines.0.medicine_id', $medicine->id);
        $response->assertJsonPath('lines.0.potency_id', $potency->id);
        $response->assertJsonPath('lines.0.company_id', $company->id);
        $response->assertJsonPath('lines.0.packing_id', $packing->id);
        $response->assertJsonPath('lines.0.group_id', $group->id);
        $response->assertJsonPath('lines.0.qty', 5);
        $response->assertJsonPath('lines.0.mrp', 100);
        $response->assertJsonPath('lines.0.batch', 'C-RET-1');
        $response->assertJsonPath('lines.0.mfg', '02/2026');
        $response->assertJsonPath('lines.0.hsn', '3004');
    }

    public function test_debit_notes_menu_opens_list(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->followingRedirects()
            ->get(route('invoices.debit-notes.index'))
            ->assertOk()
            ->assertSee('Debit Note')
            ->assertSee('New Debit Note')
            ->assertSee('Customer');
    }
}
