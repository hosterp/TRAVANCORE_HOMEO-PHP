<?php

namespace Tests\Feature;

use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChequePaymentSyncTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cheque_payment_from_payment_page_appears_on_cheque_details(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cheque Sync Customer '.uniqid(),
            'is_credit_customer' => true,
            'old_balance' => 0,
            'credit_limit' => 5000,
            'credit_limit_amount' => 5000,
        ]);

        CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'R-CHQ-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 750,
            'balance' => 750,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $response = $this->post(route('partner-payments.store'), [
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 750,
            'deposit_date' => '',
            'cheque_date' => now()->toDateString(),
            'cheque_no' => 'CHQ-SYNC-01',
            'cheque_bank' => 'Federal Bank',
            'cheque_branch' => 'Town',
            'cheque_ifsc' => 'FDRL000111',
            'bank_detail_id' => '',
            'after_action' => 'pay_bill',
            'password' => 'staff123',
        ]);

        $payment = PartnerPayment::query()->where('pharmacy_customer_id', $customer->id)->latest('id')->first();
        $this->assertNotNull($payment);
        $response->assertRedirect(route('partner-payments.show', $payment));

        $cheque = ChequeEntry::query()->where('partner_payment_id', $payment->id)->first();
        $this->assertNotNull($cheque);
        $this->assertSame('CHQ-SYNC-01', $cheque->cheque_no);
        $this->assertSame(750.0, (float) $cheque->cheque_amount);
        $this->assertSame('Town', $cheque->branch);
        $this->assertSame('FDRL000111', $cheque->ifsc);
        $this->assertSame('posted', $cheque->state);
        $this->assertSame((int) $customer->id, (int) $cheque->pharmacy_customer_id);
        $this->assertStringStartsWith('CHQ/', (string) $cheque->name);

        $index = $this->get(route('cheque-entries.index'));
        $index->assertOk();
        $index->assertSee('PDC Details');
        $index->assertSee('CHQ-SYNC-01');
        $index->assertSee('Town');
        $index->assertSee($cheque->name);

        $show = $this->get(route('cheque-entries.show', $cheque));
        $show->assertOk();
        $show->assertSee('CHQ-SYNC-01');
        $show->assertSee($payment->name);
        $show->assertSee('Party Details');
        $show->assertSee('Linked Invoices');
    }

    public function test_bouncing_payment_cheque_updates_cheque_details_state(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Cheque Bounce Customer '.uniqid(),
            'is_credit_customer' => true,
        ]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/BOUNCE1',
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cheque',
            'received_amount' => 200,
            'cheque_no' => 'CHQ-BOUNCE',
            'cheque_branch' => 'Main',
            'cheque_ifsc' => 'SBIN0001',
            'state' => 'paid',
        ]);

        ChequeEntry::query()->create([
            'name' => 'CHQ/9001',
            'cheque_no' => 'CHQ-BOUNCE',
            'pharmacy_customer_id' => $customer->id,
            'partner_payment_id' => $payment->id,
            'cheque_amount' => 200,
            'branch' => 'Main',
            'ifsc' => 'SBIN0001',
            'state' => 'posted',
        ]);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->post(route('partner-payments.bounce', $payment), ['password' => 'staff123'])->assertRedirect();

        $this->assertSame('bounced', $payment->fresh()->state);
        $this->assertSame('bounced', ChequeEntry::query()->where('partner_payment_id', $payment->id)->value('state'));
    }
}
