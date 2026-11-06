<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoicePayModalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_edit_page_shows_pay_invoice_modal_like_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create(['name' => 'Pay Modal Customer '.uniqid()]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 500,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('id="btn-pay-invoice"', false);
        $response->assertSee('name="open_pay"', false);
        $response->assertSee('value="1"', false);
        $response->assertDontSee('Pay Invoice');
        $response->assertDontSee('Register Payment');
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee('Staff Password');
        $response->assertSee('ENTER REMARKS', false);
        $response->assertSee('name="staff_password"', false);
        $response->assertSee('name="payment_amount"', false);
        $response->assertSee(route('customer-invoices.pay', $invoice), false);
        $response->assertSee('open_pay', false);
        $response->assertSee('pharmacyPayFlow', false);
        $response->assertSee('handleF12', false);
        $response->assertSee('setupInvoiceF12Shortcut', false);
        $response->assertSee('openPrintWizard', false);
        $response->assertSee('cci_print_after_pay_id', false);
        $response->assertSee('openPharmacyPrintOverlay', false);
        $response->assertSee('pay_after_save', false);
        $response->assertSee('openPasswordWizard()', false);
        // F12 empty-bill path must not fall through to Pay click (duplicate alert).
        $response->assertSee('used to fall through to Pay click and show the same alert a second time', false);
        $response->assertSee('Add products and save before paying this bill.', false);
        // Enter on staff password must not stash print-after-pay before the server accepts it.
        $response->assertSee('a failed Enter would reload the wizard and auto-open print', false);
        $response->assertDontSee('sessionStorage.setItem(printAfterPayStorageKey', false);
        $response->assertSee('type="button" name="open_pay"', false);
        $response->assertSee('Pay (F12)');
        $response->assertDontSee('Select a customer before paying this bill.');
    }

    public function test_pay_button_save_redirect_opens_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Pay Save Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit_amount' => 10000,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 10000,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Pay Save Responsible '.uniqid(),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 500,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'open_pay' => '1',
            'lines' => [],
        ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('open_pay', true);
        $response->assertSessionHas('status', 'Invoice saved.');

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertDontSee('Register Payment');
        $edit->assertSee('Invoice Password Wizard');
        $edit->assertSee('openPasswordWizard();', false);
    }

    public function test_pay_after_save_registers_payment_and_opens_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Pay After Save Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit_amount' => 10000,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 10000,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'Pay After Save Responsible '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Pay After Save Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'Pay After Save Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Pay After Save Pot '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Pay After Save Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Pay After Save Pack '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 220,
            'balance' => 220,
            'subtotal' => 220,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'pay_after_save' => '1',
            'staff_password' => 'staff123',
            'payment_amount' => 220,
            'cash_given' => 220,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->invoice_number,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'batch_no' => 'BATCH1',
                'mfg_date' => now()->format('Y-m'),
                'expiry_date' => now()->addYear()->format('Y-m'),
                'mrp' => 220,
                'qty' => 1,
                'discount_percent' => 0,
                'tax_percent' => 5,
            ]],
        ]);

        $response->assertRedirect(route('customer-invoices.create', ['print_paid' => $invoice->id]));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);
        $response->assertSessionHas('status', 'Payment registered.');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertEquals(0.0, (float) $invoice->balance);
    }

    public function test_register_payment_requires_correct_staff_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Pay Auth Customer '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit_amount' => 10000,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 10000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 200,
            'balance' => 200,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $payload = [
            'payment_amount' => 200,
            'payment_mode' => 'cash',
            'cash_given' => 200,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->invoice_number,
            'staff_password' => 'wrong-password',
        ];

        $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.pay', $invoice), $payload)
            ->assertRedirect(route('customer-invoices.edit', $invoice))
            ->assertSessionHasErrors('staff_password')
            ->assertSessionMissing('print_after_pay_id');

        $badEdit = $this->get(route('customer-invoices.edit', $invoice));
        $badEdit->assertOk();
        $badEdit->assertSee('a failed Enter would reload the wizard and auto-open print', false);
        $badEdit->assertDontSee('sessionStorage.setItem(printAfterPayStorageKey', false);
        // Failed password must not leave a server auto-print path on the edit page.
        $this->assertStringNotContainsString(
            'data-auto-print-path="/customer-invoices/'.$invoice->id.'/print',
            $badEdit->getContent()
        );

        $this->post(route('customer-invoices.pay', $invoice), array_merge($payload, [
            'staff_password' => 'staff123',
        ]))
            ->assertRedirect(route('customer-invoices.create', ['print_paid' => $invoice->id]))
            ->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertEquals(0.0, (float) $invoice->balance);
    }

    public function test_cash_pay_allowed_without_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => null,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 150,
            'balance' => 150,
            'subtotal' => 150,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
        ]);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 150,
            'payment_mode' => 'cash',
            'cash_given' => 150,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])
            ->assertRedirect(route('customer-invoices.create', ['print_paid' => $invoice->id]))
            ->assertSessionHas('print_after_pay_id', $invoice->id)
            ->assertSessionDoesntHaveErrors('pay');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertEquals(0.0, (float) $invoice->balance);
        $this->assertEquals(0.0, $invoice->outstandingBalance());

        $this->get(route('customer-invoices.index'))
            ->assertOk()
            ->assertSee($invoice->displayNumber(), false);
    }

    public function test_pay_posts_draft_cash_invoice_with_stock(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create(['name' => 'Pay Draft Customer '.uniqid()]);
        $group = PharmacyGroup::query()->create(['name' => 'Pay Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'Pay Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Pay Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Pay Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Pay Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'stock' => 50,
            'item_qty' => 50,
            'mrp' => 100,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 0,
            'subtotal' => 100,
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'entry_stock_id' => $stock->id,
            'qty' => 1,
            'mrp' => 100,
            'total' => 100,
        ]);

        $this->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 100,
            'payment_mode' => 'cash',
            'cash_given' => 100,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])
            ->assertRedirect(route('customer-invoices.create', ['print_paid' => $invoice->id]))
            ->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('posted', $invoice->state);
        $this->assertSame('paid', $invoice->payment_state);
    }

    public function test_pay_redirect_opens_new_invoice_with_print_overlay(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => null,
            'invoice_number' => 'RPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 80,
            'balance' => 80,
            'subtotal' => 80,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
        ]);

        $response = $this->followingRedirects()->post(route('customer-invoices.pay', $invoice), [
            'payment_amount' => 80,
            'payment_mode' => 'cash',
            'cash_given' => 80,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ]);

        $response->assertOk();
        $response->assertSee('pay-print-overlay', false);
        $response->assertSee('pay-print-overlay-close', false);
        $response->assertSee('Close / New Invoice');
        $response->assertSee('closePharmacyPrintOverlay', false);
        $response->assertSee('closePrintOverlayAndOpenNewInvoice', false);
        $response->assertSee('openPharmacyPrintOverlay', false);
        $response->assertSee('scheduleFramePrint', false);
        $response->assertSee('data-auto-print-path', false);
        $response->assertSee('data-new-invoice-url', false);
        $response->assertSee('data-print-overlay="1"', false);
        $response->assertSee('html=1', false);
        $response->assertSee('cci_print_after_pay_id', false);
        $response->assertSee('location.replace', false);
        $response->assertSee('/customer-invoices/create', false);
        $response->assertSee('pharmacy-print-done', false);
        $response->assertSee('/customer-invoices/'.$invoice->id.'/print?html=1', false);
        $response->assertDontSee('http://localhost/customer-invoices/'.$invoice->id.'/print', false);
        $response->assertSee('Payment registered.');
    }
}
