<?php

namespace Tests\Feature;

use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Services\Pharmacy\PaymentAllocationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PartnerPaymentFieldsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_form_shows_all_odoo_financial_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('partner-payments.create'));

        $response->assertOk();
        $response->assertSee('Payment Amount');
        $response->assertSee('Advance Amt');
        $response->assertSee('Use Advance');
        $response->assertSee('Old Balance');
        $response->assertSee('Pay Old Balance');
        $response->assertSee('Payment Mode');
        $response->assertSee('value="credit"', false);
        $response->assertSee('Validated By');
        $response->assertSee('Pay Bill');
        $response->assertSee('Cancel');
        $response->assertSee('btn-pay-bill', false);
        $response->assertDontSee('btn-confirm-pay', false);
        $response->assertSee('btn-cancel-pay', false);
        $response->assertSee('name="paid_old_balance"', false);
        $response->assertSee('name="use_advance"', false);
        $response->assertSee('id="cpay-use-advance"', false);
        $response->assertDontSee('syncUseAdvanceIntoPaymentAmount', false);
        $response->assertDontSee('advanceAddedToPayment', false);
        $response->assertSee('id="cpay-customer-search"', false);
        $response->assertSee('id="cpay-responsible-search"', false);
        $response->assertSee('list="cpay-customer-options"', false);
        $response->assertDontSee('Type to filter', false);
        $response->assertDontSee('<select name="pharmacy_customer_id"', false);
        $response->assertDontSee('<select name="responsible_person_id"', false);
        $response->assertSee('Scan or type invoice');
    }

    public function test_paid_old_balance_uses_payment_before_invoice_allocation(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Old Bal Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 25000,
            'credit_limit' => 10000,
            'credit_limit_amount' => 10000,
            'credit_remaining_amount' => 5000,
            'credit_used_amount' => 5000,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'A-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 541,
            'balance' => 541,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/TEST-OLD',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 25000,
            'old_balance' => 25000,
            'paid_old_balance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->allocateFifo($payment);

        $this->assertSame(0.0, (float) $payment->lines->sum('amount_to_pay'));
        $this->assertSame(0.0, (float) $payment->advance_amt);
        $this->assertSame(25000.0, (float) $payment->old_balance);

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local', 'name' => 'Administrator']);
        $this->actingAs($user);

        $payment = $service->confirm($payment->fresh());
        $customer->refresh();

        $this->assertSame('confirmed', $payment->state);
        $this->assertSame($user->name, $payment->validated_by);
        $this->assertSame(0.0, (float) $customer->old_balance);
        $this->assertSame(541.0, (float) CustomerInvoice::query()->whereKey($payment->lines->first()->customer_invoice_id)->value('balance'));
    }

    public function test_pay_bill_settles_old_balance_once_and_confirm_does_not_repeat_it(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Old Bal Pay Bill Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 500,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/OLD-PAY-BILL',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 200,
            'old_balance' => 500,
            'paid_old_balance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);

        $service->markPaid($payment->fresh());

        $this->assertSame('paid', $payment->fresh()->state);
        $this->assertSame(300.0, (float) $customer->fresh()->old_balance);
        $this->assertSame(200.0, (float) $payment->fresh()->old_balance_paid);

        $service->confirm($payment->fresh());

        $this->assertSame('confirmed', $payment->fresh()->state);
        $this->assertSame(300.0, (float) $customer->fresh()->old_balance);
    }

    public function test_confirm_settles_old_balance_when_customer_has_no_open_invoices(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Old Bal Only Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 500,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/OLD-ONLY',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 200,
            'old_balance' => 500,
            'paid_old_balance' => true,
            'state' => 'draft',
        ]);

        $payment = app(PaymentAllocationService::class)->confirm($payment->fresh());

        $this->assertSame('confirmed', $payment->state);
        $this->assertSame(300.0, (float) $customer->fresh()->old_balance);
    }

    public function test_cancel_paid_payment_restores_old_balance(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Old Bal Cancel Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 500,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/OLD-CANCEL',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 200,
            'old_balance' => 500,
            'paid_old_balance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $service->markPaid($payment->fresh());
        $this->assertSame(300.0, (float) $customer->fresh()->old_balance);

        $payment = $service->cancel($payment->fresh());

        $this->assertSame('cancelled', $payment->state);
        $this->assertSame(500.0, (float) $customer->fresh()->old_balance);
        $this->assertSame(0.0, (float) $payment->old_balance_paid);
    }

    public function test_show_page_displays_paid_old_balance_field(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Show Fields Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 100,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/FIELDS',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 100,
            'old_balance' => 100,
            'advance_amt' => 0,
            'paid_old_balance' => true,
            'validated_by' => 'Administrator',
            'state' => 'confirmed',
        ]);

        $response = $this->get(route('partner-payments.show', $payment));

        $response->assertOk();
        $response->assertSee('Pay Old Balance');
        $response->assertSee('Use Advance');
        $response->assertSee('Advance Amt');
        $response->assertSee('Old Balance');
        $response->assertSee('Validated By');
        $response->assertSee('Administrator');
    }

    public function test_advance_payment_mode_enables_use_advance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Mode Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 1000,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ADV-MODE-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 500,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $response = $this->post(route('partner-payments.store'), [
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'advance',
            'received_amount' => 100,
            'after_action' => 'pay_bill',
            'password' => 'staff123',
        ]);

        $payment = PartnerPayment::query()->where('pharmacy_customer_id', $customer->id)->latest('id')->firstOrFail();

        $response->assertRedirect(route('partner-payments.show', $payment));
        $this->assertSame('advance', $payment->payment_mode);
        $this->assertTrue((bool) $payment->use_advance);
        $this->assertSame(100.0, (float) $payment->advance_used);

        // Pay Bill reduced the customer advance immediately (1000 - 100 used).
        $customer->refresh();
        $this->assertSame(900.0, (float) $customer->advance_amount);
    }

    public function test_cheque_payment_mode_shows_cheque_details_and_actions(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $create = $this->get(route('partner-payments.create'));
        $create->assertOk();
        $create->assertSee('cpay-cheque-card', false);
        $create->assertSee('Cheque Details');
        $create->assertSee('Bounce Cheque');
        $create->assertSee('Clear Cheque');
        $create->assertSee('name="cheque_bank"', false);
        $create->assertSee('id="cpay-cheque-bank"', false);
        $create->assertSee(route('masters.bank-details.index'), false);
        $create->assertSee('Bank page');
        $create->assertSee('name="cheque_branch"', false);
        $create->assertSee('name="cheque_ifsc"', false);
        $create->assertSee('Credited To');
        $create->assertSee(route('masters.bank-details.create'), false);
    }

    public function test_cheque_payment_saves_without_clearance_date(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cheque Save Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CHQ-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 500,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => null,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $response = $this->post(route('partner-payments.store'), [
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 500,
            'deposit_date' => '',
            'cheque_date' => '',
            'cheque_no' => 'CHQ-1001',
            'cheque_bank' => 'SBI',
            'cheque_branch' => 'Main',
            'cheque_ifsc' => 'SBIN0001234',
            'bank_detail_id' => '',
            'after_action' => 'pay_bill',
            'password' => 'staff123',
        ]);

        $payment = PartnerPayment::query()->where('pharmacy_customer_id', $customer->id)->latest('id')->first();
        $this->assertNotNull($payment);
        $response->assertRedirect(route('partner-payments.show', $payment));
        $this->assertSame('cheque', $payment->payment_mode);
        $this->assertSame('paid', $payment->state);
        $this->assertSame('CHQ-1001', $payment->cheque_no);
        $this->assertSame('SBI', $payment->cheque_bank);
        // Branch is a place/code field — ForceUppercaseInput preserves original casing.
        $this->assertSame('Main', $payment->cheque_branch);
        $this->assertSame('SBIN0001234', $payment->cheque_ifsc);
        $this->assertNull($payment->deposit_date);

        $cheque = ChequeEntry::query()->where('partner_payment_id', $payment->id)->first();
        $this->assertNotNull($cheque);
        $this->assertSame('CHQ-1001', $cheque->cheque_no);
        $this->assertSame('posted', $cheque->state);
    }

    public function test_use_advance_decreases_customer_advance_amount_on_confirm(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Use Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 1000,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 3500,
            'credit_used_amount' => 1500,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ADV-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 700,
            'balance' => 700,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        // Partial payment: Payment Amount 200 is funded from the advance, leaving the rest of the bill open.
        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/ADV-USE',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 200,
            'use_advance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->markPaid($payment);

        $this->assertSame(200.0, (float) $payment->lines->sum('amount_to_pay'));
        $this->assertSame(200.0, (float) $payment->advance_used);
        $this->assertSame(0.0, (float) $payment->advance_amt);

        // Pay Bill deducts only the advance used, immediately.
        $customer->refresh();
        $this->assertSame(800.0, (float) $customer->advance_amount);

        $payment = $service->confirm($payment->fresh());
        $customer->refresh();
        $invoice->refresh();

        $this->assertSame('confirmed', $payment->state);
        // Confirm must not deduct the advance a second time.
        $this->assertSame(800.0, (float) $customer->advance_amount);
        $this->assertSame(500.0, (float) $invoice->balance);
        $this->assertSame('partial', $invoice->payment_state);

        $service->cancel($payment->fresh());
        $customer->refresh();
        $invoice->refresh();

        $this->assertSame('cancelled', $payment->fresh()->state);
        $this->assertSame(700.0, (float) $invoice->balance);
        $this->assertSame(1000.0, (float) $customer->advance_amount);
    }

    public function test_full_bill_can_be_paid_from_advance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Full Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 1000,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ADV-FULL-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 700,
            'balance' => 700,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/ADV-FULL',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'advance',
            'received_amount' => 700,
            'use_advance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->markPaid($payment);

        $this->assertSame(700.0, (float) $payment->lines->sum('amount_to_pay'));
        $this->assertSame(700.0, (float) $payment->advance_used);
        $this->assertSame(0.0, (float) $payment->advance_amt);

        $customer->refresh();
        $this->assertSame(300.0, (float) $customer->advance_amount);

        $payment = $service->confirm($payment->fresh());
        $invoice->refresh();
        $customer->refresh();

        $this->assertSame(0.0, (float) $invoice->balance);
        // Confirm does not deduct the advance again.
        $this->assertSame(300.0, (float) $customer->advance_amount);
    }

    public function test_payment_shows_the_advance_used_and_cancel_keeps_advance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Display Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 1000,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 4300,
            'credit_used_amount' => 700,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ADV-DISPLAY-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 700,
            'balance' => 700,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/ADV-DISPLAY',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 200,
            'use_advance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->markPaid($payment);

        $this->assertSame(200.0, (float) $payment->advance_used);

        $show = $this->get(route('partner-payments.show', $payment));
        $show->assertOk();
        $show->assertSee('<dt>Advance Amt</dt>', false);
        $show->assertSee('<dd>800.00</dd>', false);
        $show->assertSee('<dt>Advance Used</dt>', false);
        $show->assertSee('<dd>200.00</dd>', false);

        $service->cancel($payment->fresh());
        $customer->refresh();

        $this->assertSame('cancelled', $payment->fresh()->state);
        $this->assertSame(1000.0, (float) $customer->advance_amount);
    }

    public function test_cancelling_a_confirmed_advance_payment_restores_the_customer_advance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Advance Restore Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'advance_amount' => 1000,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ADV-RESTORE-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 700,
            'balance' => 700,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/ADV-RESTORE',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'advance',
            'received_amount' => 200,
            'use_advance' => true,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->confirm($service->markPaid($payment)->fresh());

        $customer->refresh();
        $this->assertSame('confirmed', $payment->state);
        $this->assertSame(800.0, (float) $customer->advance_amount);

        $service->cancel($payment->fresh());

        $customer->refresh();
        $this->assertSame(1000.0, (float) $customer->advance_amount);

        $create = $this->get(route('partner-payments.create'));
        $create->assertOk();
        $create->assertSee('data-advance-amount="1000.00"', false);
    }

    public function test_draft_show_page_has_pay_bill_and_cancel_actions(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Draft Actions Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 50,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/ACTIONS',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 50,
            'old_balance' => 50,
            'state' => 'draft',
        ]);

        $response = $this->get(route('partner-payments.show', $payment));

        $response->assertOk();
        $response->assertSee('btn-pay-bill', false);
        $response->assertDontSee('btn-confirm-pay', false);
        $response->assertSee('btn-cancel-pay', false);
        $response->assertSee('Pay Bill');
        $response->assertDontSee('>Confirm</button>', false);
        $response->assertSee('Cancel');
    }

    public function test_pay_bill_moves_payment_status_to_paid(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Pay Bill Status Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/PAID-STATUS',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 100,
            'state' => 'draft',
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $response = $this->post(route('partner-payments.allocate', $payment), [
            'password' => 'staff123',
        ]);

        $response->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->state);

        $show = $this->get(route('partner-payments.show', $payment));
        $show->assertOk();
        $this->assertSame('paid', $payment->fresh()->state);
        $show->assertSee('Paid');
        $show->assertSee('Confirm');
        $this->assertStringNotContainsString(
            '>Pay Bill</button>',
            $show->getContent()
        );
    }

    public function test_edit_page_loads_even_when_customer_has_no_open_payable_balance(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Settled Edit Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/EDIT79',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 100,
            'state' => 'draft',
        ]);

        $response = $this->get(route('partner-payments.edit', $payment));

        $response->assertOk();
        $response->assertSee('PAY/EDIT79');
        $response->assertSee($customer->name);
        $response->assertSee('Pay Bill');
    }
}
