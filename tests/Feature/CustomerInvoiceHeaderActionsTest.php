<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyResponsible;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceHeaderActionsTest extends TestCase
{
    use DatabaseTransactions;

    private function staffUser(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        if (! $user->staff_password) {
            $user->forceFill(['staff_password' => Hash::make('staff123')])->save();
        }

        return $user;
    }

    public function test_edit_form_exposes_header_action_buttons(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'History Link Customer '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('>New</a>', false);
        $response->assertSee(route('customer-invoices.create'), false);
        $response->assertDontSee('id="btn-payment-history"', false);
        $response->assertDontSee('Previous Receipt History');
        $response->assertDontSee('Invoice Line Payment History');
        $response->assertDontSee('id="invoice-payment-history"', false);
        $response->assertSee('id="btn-save-invoice"', false);
        $response->assertSee('Save As Holding Invoice');
        $response->assertSee('Print Invoice(F10)');
        $response->assertSee('Search Stock (F3)');
        $response->assertSee('js-open-hold-wizard', false);
        $response->assertSee('hold-password-wizard', false);
        $response->assertSee('js-open-verify-wizard', false);
        $response->assertSee('verify-password-wizard', false);
        $response->assertSee('name="staff_name"', false);
        $response->assertSee("e.key === 'F10'", false);
        $response->assertSee("e.key === 'F3'", false);
        $response->assertSee(route('customer-invoices.print', $invoice), false);
    }

    public function test_save_keeps_user_on_edit_form(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Save Customer '.uniqid(),
            'is_credit_customer' => false,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'lines' => [],
        ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');
    }

    public function test_save_requires_line_master_fields_but_not_customer(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $withoutCustomer = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'payment_mode' => 'cash',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'lines' => [],
            ]);
        $withoutCustomer->assertRedirect(route('customer-invoices.edit', $invoice));
        $withoutCustomer->assertSessionDoesntHaveErrors(['pharmacy_customer_id']);
        $withoutCustomer->assertSessionHas('status');

        $incompleteLine = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'payment_mode' => 'cash',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'lines' => [
                    [
                        'qty' => 2,
                        'mrp' => 50,
                    ],
                ],
            ]);
        $incompleteLine->assertSessionHasErrors([
            'lines.0.medicine_id',
            'lines.0.potency_id',
            'lines.0.company_id',
            'lines.0.packing_id',
            'lines.0.group_id',
        ]);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertDontSee('Customer *');
        $edit->assertSee('js-line-required', false);
        $edit->assertSee('data-required-label="Group"', false);
        $edit->assertSee('validateRequiredLineFields', false);
        $edit->assertSee('syncResponsibleRequired', false);
    }

    public function test_credit_payment_requires_responsible_person(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('pharmacyValidateResponsibleForCredit', false);
        $edit->assertSee('Responsible person is required for Credit payment mode.', false);

        $missing = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'lines' => [],
            ]);
        $missing->assertSessionHasErrors(['responsible_person_id']);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Resp Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 1000,
            'credit_limit_amount' => 1000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 0,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Credit Responsible '.uniqid(),
        ]);

        $ok = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'responsible_person_id' => $responsible->id,
            'lines' => [],
        ]);
        $ok->assertRedirect(route('customer-invoices.edit', $invoice));
        $ok->assertSessionHas('status');
        $this->assertSame($responsible->id, (int) $invoice->fresh()->responsible_person_id);
    }

    public function test_credit_pay_after_save_requires_responsible_person(): void
    {
        $user = $this->staffUser();
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Pay Resp Cust '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 5000,
            'credit_used_amount' => 0,
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 100,
            'balance' => 100,
        ]);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'pharmacy_customer_id' => $customer->id,
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'pay_after_save' => '1',
                'staff_password' => 'staff123',
                'payment_amount' => 100,
                'cash_given' => 100,
                'payment_date' => now()->toDateString(),
                'lines' => [],
            ]);

        $response->assertSessionHasErrors(['responsible_person_id']);
        $this->assertNotSame('paid', $invoice->fresh()->payment_state);
    }

    public function test_save_as_hold_bill_requires_password_and_parks_holding_invoice(): void
    {
        $user = $this->staffUser();
        // Logged-in user password must not be the one used below — Hold accepts any staff.
        $user->forceFill([
            'staff_password' => Hash::make('actor-staff-password'),
            'password' => Hash::make('actor-login-password'),
        ])->save();
        $this->actingAs($user);

        $otherStaff = User::factory()->create([
            'email' => 'hold-other-'.uniqid().'@homeo.local',
            'password' => Hash::make('other-login'),
        ]);
        $otherStaff->forceFill([
            'staff_password' => Hash::make('other-staff-hold'),
        ])->save();

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Medicine '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 20,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'HB1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $originalNumber = $invoice->invoice_number;
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'HB1',
            'qty' => 3,
            'mrp' => 10,
            'unit_p' => 10,
            'unit_tp' => 10,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 30,
            'discount_percent' => 0,
        ]);

        $bad = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.hold', $invoice), [
                'password' => 'wrong',
            ]);
        $bad->assertRedirect(route('customer-invoices.edit', $invoice));
        $bad->assertSessionHasErrors('password');
        $bad->assertSessionHas('open_hold', true);
        $this->assertSame('draft', $invoice->fresh()->state);

        // Draft save already reduces stock; hold only parks the bill.
        app(CustomerInvoiceService::class)
            ->allocateStockForInvoice($invoice->fresh('lines'));
        $this->assertSame(17.0, (float) $stock->fresh()->stock);

        $ok = $this->post(route('customer-invoices.hold', $invoice), [
            'password' => 'other-staff-hold',
        ]);
        $ok->assertRedirect(route('holding-invoices.index'));
        $ok->assertSessionHas('status');

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->is_holding_invoice);
        $this->assertSame('moved_to_holding', $invoice->state);
        // The customer bill stays on record, read-only and with its own number.
        $this->assertSame($originalNumber, $invoice->invoice_number);
        $this->assertFalse((bool) $invoice->holding_is_open);
        $this->assertSame(17.0, (float) $stock->fresh()->stock);
        $this->assertSame(0.0, (float) $stock->fresh()->hold_qty);
        $this->assertSame(1, $invoice->lines()->count());

        // Holding lives on its own bill with the holding-series number.
        $held = CustomerInvoice::query()
            ->where('is_holding_invoice', true)
            ->whereKeyNot($invoice->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) $held->holding_is_open);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $held->invoice_number);
        $this->assertSame($held->invoice_number, $held->displayNumber());
        $this->assertSame(1, $held->lines()->count());
        $this->assertSame(17.0, (float) $stock->fresh()->stock);
        $ok->assertSessionHas('status', 'Bill moved to holding invoice as '.$held->displayNumber().'.');

        $tree = $this->get(route('customer-invoices.index'));
        $tree->assertOk();
        $tree->assertSee('Move to Holding Invoice');
        $tree->assertSee($originalNumber, false);
        $tree->assertSee('ci-row-moved-to-holding', false);

        $holdingIndex = $this->get(route('holding-invoices.index'));
        $holdingIndex->assertOk();
        $holdingIndex->assertSee($held->displayNumber(), false);
        $holdingIndex->assertSee('Imported from Customer Invoice');
        $holdingIndex->assertDontSee($originalNumber, false);

        // The customer bill still opens from Customer Invoices, read-only.
        $customerView = $this->get(route('customer-invoices.edit', $invoice));
        $customerView->assertOk();
        $customerView->assertSee($originalNumber, false);
        $customerView->assertSee('Move to Holding Invoice');
        $customerView->assertSee('data-paid-readonly="1"', false);
        $customerView->assertDontSee('id="btn-save-invoice"', false);
    }

    public function test_save_as_holding_button_opens_password_wizard_then_hold_after_save(): void
    {
        $user = $this->staffUser();
        $user->forceFill([
            'staff_password' => Hash::make('hold-after-save-pwd'),
            'password' => Hash::make('actor-login-password'),
        ])->save();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 50,
            'balance' => 50,
        ]);
        $originalNumber = $invoice->invoice_number;

        $form = $this->get(route('customer-invoices.edit', $invoice));
        $form->assertOk();
        $form->assertSee('id="btn-hold-invoice"', false);
        $form->assertSee('js-open-hold-wizard', false);
        $form->assertSee('hold_after_save', false);

        $this->put(route('customer-invoices.update', $invoice), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'hold_after_save' => '1',
            'password' => 'hold-after-save-pwd',
            'lines' => [],
        ])
            ->assertRedirect(route('holding-invoices.index'))
            ->assertSessionHas('status');

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->is_holding_invoice);
        $this->assertSame('moved_to_holding', $invoice->state);
        // The customer bill keeps its number; the holding bill is a new record.
        $this->assertSame($originalNumber, $invoice->invoice_number);

        $held = CustomerInvoice::query()
            ->where('is_holding_invoice', true)
            ->whereKeyNot($invoice->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) $held->holding_is_open);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $held->invoice_number);

        $holdingIndex = $this->get(route('holding-invoices.index'));
        $holdingIndex->assertOk();
        $holdingIndex->assertSee($held->displayNumber(), false);
    }

    public function test_print_invoice_renders_printable_template(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 50,
        ]);

        $response = $this->get(route('customer-invoices.print', ['customer_invoice' => $invoice, 'html' => 1]));
        $response->assertOk();
        $response->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $response->assertSee('TAX INVOICE');
        $response->assertSee('(Goods and services tax invoice rule)');
        $response->assertSee('Party');
        $response->assertDontSee('Customer Name');
        $response->assertSee('Invoice No');
        $response->assertSee('PRODUCT NAME');
        $response->assertDontSee('>RATE</th>', false);
        $response->assertDontSee('>EXPIRY</th>', false);
        $response->assertSee('font-family: "Liberation Sans", Arial, sans-serif', false);
        $response->assertSee('line-email', false);
        $response->assertSee('GST%', false);
        $response->assertSee('GROSS AMT');
        $response->assertSee('BANK DETAILS');
        $response->assertSee('Federal Bank 19520200000244');
        $response->assertSee('Tax Details');
        $response->assertSee('GST 5');
        $response->assertDontSee('GST 28');
        $response->assertSee('CGST');
        $response->assertSee('SGST');
        $response->assertSee('Authorised Signatory');
        $response->assertSee('Invoice Amount');
        $response->assertSee('Computer Generated Invoice');
        $response->assertSee('height: 287mm', false);
        $response->assertSee('sheet-foot', false);
        $response->assertSee('class="invbox"', false);
        $response->assertSee('Open PDF');
        $response->assertSee($invoice->displayNumber());

        $pdf = $this->get(route('customer-invoices.print', $invoice));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_print_shows_doctor_and_equal_cgst_sgst_split(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $doctor = PharmacyDoctor::query()->firstOrCreate(['name' => 'Dr Harikrishnan']);
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'pharmacy_doctor_id' => $doctor->id,
            'tax_total' => 0.05,
            'subtotal' => 1.00,
            'total' => 1.05,
        ]);

        $response = $this->get(route('customer-invoices.print', ['customer_invoice' => $invoice, 'html' => 1]));
        $response->assertOk();
        // Odd tax cents must still split so CGST + SGST equals tax with no 0.01 drift on totals.
        $response->assertSee('>0.03</td>', false);
        $response->assertSee('>0.02</td>', false);
    }

    public function test_paid_invoice_edit_is_readonly_and_open_status_is_not_active(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 50,
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('is-paid-readonly', false);
        $response->assertSee('data-paid-readonly="1"', false);
        $response->assertDontSee('id="btn-save-invoice"', false);
        // Open pill must not be active when Paid is.
        $response->assertDontSee('cci-status-pill is-active">Open</span>', false);
        $response->assertSee('cci-status-pill is-active">Paid</span>', false);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertSessionHasErrors('state');
    }

    public function test_moved_to_holding_invoice_is_readonly_and_hides_action_buttons(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'total' => 50,
        ]);

        $customerResponse = $this->get(route('customer-invoices.edit', $invoice));
        $customerResponse->assertOk();
        $customerResponse->assertSee('is-paid-readonly', false);
        $customerResponse->assertSee('data-paid-readonly="1"', false);
        $customerResponse->assertDontSee('id="btn-save-invoice"', false);
        $customerResponse->assertDontSee('id="btn-pay-invoice"', false);
        $customerResponse->assertDontSee('id="btn-cancel-invoice"', false);
        $customerResponse->assertDontSee('id="btn-print-invoice"', false);
        $customerResponse->assertDontSee('id="btn-verify-invoice"', false);
        $customerResponse->assertDontSee('>Import to Invoice<', false);
        $customerResponse->assertDontSee('id="cancel-password-wizard"', false);
        $customerResponse->assertDontSee('id="pay-password-wizard"', false);
        $customerResponse->assertDontSee('id="pay-modal-form"', false);

        $holdingResponse = $this->get(route('holding-invoices.edit', $invoice));
        $holdingResponse->assertOk();
        // Holding page stays editable for lines + Import (not paid-readonly).
        $holdingResponse->assertSee('data-paid-readonly="0"', false);
        $holdingResponse->assertDontSee('id="btn-save-invoice"', false);
        $holdingResponse->assertDontSee('id="btn-pay-invoice"', false);
        $holdingResponse->assertDontSee('id="btn-cancel-invoice"', false);
        $holdingResponse->assertDontSee('id="btn-verify-invoice"', false);
        $holdingResponse->assertSee('id="btn-print-invoice"', false);
        $holdingResponse->assertSee('>Import to Invoice<', false);
        $holdingResponse->assertSee('id="btn-holding-import-to-invoice"', false);
        $holdingResponse->assertSee('id="invoice-lines-body"', false);
        $holdingResponse->assertDontSee('id="cancel-password-wizard"', false);
        $holdingResponse->assertDontSee('id="pay-password-wizard"', false);
        $holdingResponse->assertDontSee('id="pay-modal-form"', false);

        $this->put(route('customer-invoices.update', $invoice), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'lines' => [],
        ])->assertSessionHasErrors('state');

        // Holding route may still persist expense for print; lines/state stay locked.
        $this->put(route('holding-invoices.update', $invoice), [
            'expense_amt' => 12.5,
            'expense_note' => 'Delivery',
            'lines' => [],
        ])->assertRedirect(route('holding-invoices.edit', $invoice));

        $invoice->refresh();
        $this->assertSame('moved_to_holding', $invoice->state);
        $this->assertEqualsWithDelta(12.5, (float) $invoice->expense_amt, 0.001);
        $this->assertSame('DELIVERY', $invoice->expense_note);
    }

    public function test_cancel_posted_invoice_restores_stock_with_staff_password(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Cancel Medicine '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 7,
            'hold_qty' => 0,
            'mrp' => 20,
            'batch' => 'CB1',
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 40,
            'balance' => 0,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'CB1',
            'qty' => 2,
            'mrp' => 20,
            'unit_p' => 20,
            'unit_tp' => 20,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 40,
            'discount_percent' => 0,
        ]);

        $bad = $this->from(route('customer-invoices.show', $invoice))
            ->post(route('customer-invoices.cancel', $invoice), [
                'password' => 'wrong',
            ]);
        $bad->assertSessionHasErrors('password');
        $this->assertSame('posted', $invoice->fresh()->state);
        $this->assertSame(7.0, (float) $stock->fresh()->stock);

        $ok = $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ]);
        $ok->assertRedirect(route('customer-invoices.index'));
        $ok->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('cancelled', $invoice->state);
        $this->assertSame(9.0, (float) $stock->fresh()->stock);
    }

    public function test_cancel_reverses_credit_usage_for_credit_invoice(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cancel Credit Customer',
            'is_credit_customer' => true,
            'credit_limit' => 500,
            'credit_limit_amount' => 500,
            'credit_used_amount' => 120,
            'credit_remaining_amount' => 380,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 120,
            'balance' => 120,
        ]);

        $this->post(route('customer-invoices.cancel', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('customer-invoices.index'));

        $customer->refresh();
        $this->assertSame(0.0, (float) $customer->credit_used_amount);
        $this->assertSame(500.0, (float) $customer->credit_remaining_amount);
        $this->assertSame('cancelled', $invoice->fresh()->state);
    }
}
