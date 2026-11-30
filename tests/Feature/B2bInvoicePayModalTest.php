<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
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

class B2bInvoicePayModalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_b2b_edit_page_shows_pay_f12_same_as_cash_credit(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Pay Modal Cust '.uniqid(),
            'is_b2b' => true,
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'B2BPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 100,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_b2b_invoice' => true,
        ]);

        $response = $this->get(route('b2b-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('B2B TAX INVOICE');
        $response->assertSee('cci-invoice-number-chip', false);
        $response->assertSee($invoice->displayNumber(), false);
        $response->assertSee('Pay (F12)');
        $response->assertSee('id="btn-pay-invoice"', false);
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee('setupInvoiceF12Shortcut', false);
        $response->assertSee('pharmacyPayFlow', false);
        $response->assertSee('pay_after_save', false);
        $response->assertSee(route('customer-invoices.pay', $invoice), false);
    }

    public function test_b2b_credit_save_and_pay_require_responsible_person(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Credit Resp Cust '.uniqid(),
            'is_b2b' => true,
            'is_credit_customer' => true,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 5000,
            'credit_used_amount' => 0,
            'gst_no' => '32AAAAA0000A1Z5',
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
            'is_b2b_invoice' => true,
        ]);

        $edit = $this->get(route('b2b-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('pharmacyValidateResponsibleForCredit', false);

        $missing = $this->from(route('b2b-invoices.edit', $invoice))
            ->put(route('b2b-invoices.update', $invoice), [
                'pharmacy_customer_id' => $customer->id,
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'lines' => [],
            ]);
        $missing->assertSessionHasErrors(['responsible_person_id']);

        $payMissing = $this->from(route('b2b-invoices.edit', $invoice))
            ->put(route('b2b-invoices.update', $invoice), [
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
        $payMissing->assertSessionHasErrors(['responsible_person_id']);
        $this->assertNotSame('paid', $invoice->fresh()->payment_state);
    }

    public function test_b2b_open_pay_save_redirect_opens_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Open Pay Cust '.uniqid(),
            'is_b2b' => true,
        ]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 100,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_b2b_invoice' => true,
        ]);

        $response = $this->put(route('b2b-invoices.update', $invoice), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'open_pay' => '1',
            'lines' => [],
        ]);

        $response->assertRedirect(route('b2b-invoices.edit', $invoice));
        $response->assertSessionHas('open_pay', true);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('Invoice Password Wizard');
        $edit->assertSee('openPasswordWizard();', false);
    }

    public function test_b2b_pay_after_save_registers_payment_and_opens_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Pay After Cust '.uniqid(),
            'is_b2b' => true,
            'is_credit_customer' => true,
            'credit_limit_amount' => 10000,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 10000,
        ]);
        $responsible = PharmacyResponsible::query()->create([
            'name' => 'B2B Pay After Resp '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'B2B Pay After Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'B2B Pay After Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'B2B Pay After Pot '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'B2B Pay After Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'B2B Pay After Pack '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => 'B2BPAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 220,
            'balance' => 220,
            'subtotal' => 220,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_b2b_invoice' => true,
        ]);

        $response = $this->put(route('b2b-invoices.update', $invoice), [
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
                'batch_no' => 'B2B1',
                'mfg_date' => now()->format('Y-m'),
                'expiry_date' => now()->addYear()->format('Y-m'),
                'mrp' => 220,
                'qty' => 1,
                'discount_percent' => 0,
                'tax_percent' => 5,
            ]],
        ]);

        $response->assertRedirect(route('b2b-invoices.edit', $invoice));
        $response->assertSessionHas('status', 'Payment registered.');
        $response->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertTrue((bool) $invoice->is_b2b_invoice);
        $this->assertEquals(0.0, (float) $invoice->balance);

        // Follow pay → new B2B draft with paid-invoice print overlay.
        $afterPay = $this->followRedirects($response);
        $afterPay->assertOk();
        $afterPay->assertSee('id="pay-print-overlay"', false);
        $afterPay->assertSee('/customer-invoices/'.$invoice->id.'/print', false);
        $afterPay->assertSee('from_pay=1', false);
        $afterPay->assertDontSee('from_pay=1&autoprint=1', false);
    }

    public function test_b2b_pay_keeps_b2b_flag_and_a_number_without_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'B2B Keep Num Med '.uniqid(),
            'can_be_sold' => true,
        ]);
        $group = PharmacyGroup::query()->create([
            'name' => 'B2B Keep Num Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'B2B Keep Num Pot '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'B2B Keep Num Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'B2B Keep Num Pack '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => null,
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 100,
            'subtotal' => 100,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_b2b_invoice' => true,
        ]);
        $invoice->refresh();
        $this->assertMatchesRegularExpression('/^A\d{3,}$/', (string) $invoice->invoice_number);
        $originalNumber = $invoice->invoice_number;

        $response = $this->put(route('b2b-invoices.update', $invoice), [
            'payment_mode' => 'cash',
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
            'payment_ref' => $originalNumber,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'potency_id' => $potency->id,
                'company_id' => $company->id,
                'packing_id' => $packing->id,
                'group_id' => $group->id,
                'batch_no' => 'B2BK1',
                'mfg_date' => now()->format('Y-m'),
                'expiry_date' => now()->addYear()->format('Y-m'),
                'mrp' => 100,
                'qty' => 1,
                'discount_percent' => 0,
                'tax_percent' => 5,
            ]],
        ]);

        $response->assertRedirect(route('b2b-invoices.edit', $invoice));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_state);
        $this->assertTrue((bool) $invoice->is_b2b_invoice);
        $this->assertSame($originalNumber, $invoice->invoice_number);
        $this->assertTrue($invoice->isB2bBill());
    }

    public function test_b2b_create_with_print_paid_keeps_print_overlay_flash(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $paid = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'paid',
            'status' => 'paid',
            'payment_state' => 'paid',
            'total' => 50,
            'balance' => 0,
            'is_b2b_invoice' => true,
        ]);

        $response = $this->get(route('b2b-invoices.create', ['print_paid' => $paid->id]));
        $response->assertRedirect();
        $response->assertSessionHas('print_after_pay_id', $paid->id);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('/customer-invoices/'.$paid->id.'/print', false);
        $edit->assertSee('id="pay-print-overlay"', false);
        $edit->assertSee('aria-hidden="false"', false);
    }
}
