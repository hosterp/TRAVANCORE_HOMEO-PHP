<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Services\Pharmacy\PaymentAllocationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PaymentAllocationFifoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fifo_allocates_oldest_invoices_first(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Customer',
            'is_credit_customer' => true,
            'credit_limit' => 10000,
            'credit_limit_amount' => 10000,
            'credit_remaining_amount' => 2000,
            'credit_used_amount' => 8000,
        ]);

        $old = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-001',
            'invoice_date' => '2026-01-01',
            'total' => 1000,
            'balance' => 1000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $mid = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-002',
            'invoice_date' => '2026-02-01',
            'total' => 1500,
            'balance' => 1500,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $new = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-003',
            'invoice_date' => '2026-03-01',
            'total' => 2000,
            'balance' => 2000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/00001',
            'sequence' => 1,
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 2200,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->allocateFifo($payment);

        $byInvoice = $payment->lines->keyBy('customer_invoice_id');

        $this->assertEquals(1000.0, (float) $byInvoice[$old->id]->amount_to_pay);
        $this->assertEquals(0.0, (float) $byInvoice[$old->id]->balance_after);
        $this->assertTrue($byInvoice[$old->id]->selected);

        $this->assertEquals(1200.0, (float) $byInvoice[$mid->id]->amount_to_pay);
        $this->assertEquals(300.0, (float) $byInvoice[$mid->id]->balance_after);
        $this->assertTrue($byInvoice[$mid->id]->selected);

        $this->assertEquals(0.0, (float) $byInvoice[$new->id]->amount_to_pay);
        $this->assertEquals(2000.0, (float) $byInvoice[$new->id]->balance_after);
        $this->assertFalse($byInvoice[$new->id]->selected);
    }

    public function test_confirm_updates_invoice_balances_and_customer_credit(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Customer 2',
            'is_credit_customer' => true,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 4000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-010',
            'invoice_date' => '2026-01-15',
            'total' => 2500,
            'balance' => 2500,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/00002',
            'sequence' => 2,
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'upi',
            'received_amount' => 2500,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $paid = $service->markPaid($payment);
        $this->assertSame('paid', $paid->state);

        $confirmed = $service->confirm($paid->fresh());

        $this->assertSame('confirmed', $confirmed->state);

        $invoice->refresh();
        $this->assertEquals(0.0, (float) $invoice->balance);
        $this->assertSame('paid', $invoice->payment_state);

        $customer->refresh();
        // Used/Remaining are rebuilt from unpaid credit invoices after payment.
        $this->assertEquals(0.0, (float) $customer->credit_used_amount);
        $this->assertEquals(5000.0, (float) $customer->credit_remaining_amount);
        $this->assertEquals(0.0, $customer->effectiveCreditUsed());
        $this->assertEquals(5000.0, $customer->effectiveCreditRemaining());

        $cancelled = $service->cancel($confirmed->fresh());
        $this->assertSame('cancelled', $cancelled->state);

        $invoice->refresh();
        $this->assertEquals(2500.0, (float) $invoice->balance);
        $this->assertSame('not_paid', $invoice->payment_state);

        $customer->refresh();
        $this->assertEquals(2500.0, (float) $customer->credit_used_amount);
        $this->assertEquals(2500.0, (float) $customer->credit_remaining_amount);
        $this->assertEquals(2500.0, $customer->effectiveCreditUsed());
        $this->assertEquals(2500.0, $customer->effectiveCreditRemaining());
    }

    public function test_double_confirm_does_not_subtract_again_and_cancel_restores_original_balances(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Double Confirm Customer',
            'is_credit_customer' => true,
            'credit_limit' => 10000,
            'credit_limit_amount' => 10000,
        ]);

        $jan = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-DC-1',
            'invoice_date' => '2026-01-01',
            'total' => 1000,
            'balance' => 1000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $feb = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-DC-2',
            'invoice_date' => '2026-02-01',
            'total' => 1500,
            'balance' => 1500,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $mar = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-DC-3',
            'invoice_date' => '2026-03-01',
            'total' => 2000,
            'balance' => 2000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'status' => 'posted',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/DOUBLE-CONFIRM',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 1200,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $paid = $service->markPaid($payment);
        $confirmed = $service->confirm($paid->fresh());

        $this->assertEquals(0.0, (float) $jan->fresh()->balance);
        $this->assertEquals(1300.0, (float) $feb->fresh()->balance);
        $this->assertEquals(2000.0, (float) $mar->fresh()->balance);

        // Second confirm with the stale paid model (the old bug path) and with a fresh model.
        $service->confirm($paid);
        $service->confirm($confirmed->fresh());

        $this->assertEquals(0.0, (float) $jan->fresh()->balance);
        $this->assertEquals(1300.0, (float) $feb->fresh()->balance);
        $this->assertEquals(2000.0, (float) $mar->fresh()->balance);

        $service->cancel($confirmed->fresh());

        $this->assertEquals(1000.0, (float) $jan->fresh()->balance);
        $this->assertEquals(1500.0, (float) $feb->fresh()->balance);
        $this->assertEquals(2000.0, (float) $mar->fresh()->balance);
        $this->assertEquals(4500.0, (float) $customer->fresh()->credit_used_amount);
    }

    public function test_partial_payment_marks_invoice_partial(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Partial Customer',
            'is_credit_customer' => true,
            'credit_limit_amount' => 3000,
            'credit_remaining_amount' => 500,
            'credit_used_amount' => 2500,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'CR-020',
            'invoice_date' => '2026-04-01',
            'total' => 1000,
            'balance' => 1000,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/00003',
            'sequence' => 3,
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 400,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $service->allocateFifo($payment);
        $service->confirm($payment->fresh());

        $invoice->refresh();
        $this->assertEquals(600.0, (float) $invoice->balance);
        $this->assertSame('partial', $invoice->payment_state);

        $customer->refresh();
        $this->assertEquals(600.0, (float) $customer->credit_used_amount);
        $this->assertEquals(2400.0, (float) $customer->credit_remaining_amount);
        $this->assertEquals(600.0, $customer->effectiveCreditUsed());
        $this->assertEquals(2400.0, $customer->effectiveCreditRemaining());
    }

    public function test_fifo_allocates_draft_credit_invoices_with_null_payment_state(): void
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Draft Credit Alloc '.uniqid(),
            'is_credit_customer' => true,
            'credit_limit' => 12000,
            'credit_limit_amount' => 12000,
            'credit_remaining_amount' => 1000,
            'credit_used_amount' => 11000,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'R0-DRAFT',
            'invoice_date' => now()->toDateString(),
            'total' => 11000,
            'balance' => 11000,
            'payment_mode' => 'credit',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => null,
            'is_credit_customer' => false,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/DRAFT-1',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 1000,
            'state' => 'draft',
        ]);

        $service = app(PaymentAllocationService::class);
        $payment = $service->allocateFifo($payment);

        $line = $payment->lines->firstWhere('customer_invoice_id', $invoice->id);
        $this->assertNotNull($line);
        $this->assertSame(1000.0, (float) $line->amount_to_pay);
        $this->assertTrue((bool) $line->selected);
    }
}
