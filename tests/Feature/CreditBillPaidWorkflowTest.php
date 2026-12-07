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

class CreditBillPaidWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function staffUser(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        return $user;
    }

    /**
     * @return array{0: CustomerInvoice, 1: array<int, array<string, mixed>>}
     */
    private function creditBill(bool $b2b = false): array
    {
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Paid Flow Customer '.uniqid(),
            'is_credit_customer' => true,
            'is_b2b' => $b2b,
            'credit_limit_amount' => 10000,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 10000,
        ]);
        $responsible = PharmacyResponsible::query()->create(['name' => 'Paid Flow Resp '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create(['name' => 'Paid Flow Med '.uniqid(), 'can_be_sold' => true]);
        $group = PharmacyGroup::query()->create(['name' => 'Paid Flow Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'Paid Flow Pot '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Paid Flow Co '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Paid Flow Pack '.uniqid()]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $responsible->id,
            'invoice_number' => ($b2b ? 'B2BPAID-' : 'RPAID-').uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 500,
            'balance' => 500,
            'subtotal' => 500,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'is_credit_customer' => true,
            'is_b2b_invoice' => $b2b,
        ]);

        $line = [
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'PAID-1',
            'mrp' => 500,
            'qty' => 1,
            'discount_percent' => 0,
            'tax_percent' => 0,
        ];

        return [$invoice, $line];
    }

    public function test_credit_invoice_shows_credit_pay_and_staff_password_popup_instead_of_pay(): void
    {
        $this->actingAs($this->staffUser());
        [$invoice] = $this->creditBill();

        $response = $this->get(route('customer-invoices.edit', $invoice));

        $response->assertOk();
        $response->assertSee('id="btn-pay-invoice"', false);
        $response->assertSee('>Credit Pay</button>', false);
        $response->assertSee('id="btn-credit-pay"', false);
        $response->assertSee('>Staff Password</h2>', false);
        $response->assertDontSee('Staff Name');
        $response->assertSee('id="paid-password-submit"', false);
        $response->assertSee('>Submit</button>', false);
    }

    public function test_b2b_credit_invoice_shows_credit_pay_and_staff_password_popup(): void
    {
        $this->actingAs($this->staffUser());
        [$invoice] = $this->creditBill(true);

        $response = $this->get(route('b2b-invoices.edit', $invoice));

        $response->assertOk();
        // Green required-field / yellow focus pattern shared with supplier invoices.
        $response->assertSee('background-color: #dcfce7', false);
        $response->assertSee('td:has(input:focus)', false);
        $response->assertSee('>Credit Pay</button>', false);
        $response->assertSee('id="btn-credit-pay"', false);
        $response->assertDontSee('Staff Name');
        $response->assertSee('>Staff Password</h2>', false);
        $response->assertSee('>Submit</button>', false);
    }

    public function test_cash_invoice_keeps_pay_button_without_paid_popup(): void
    {
        $this->actingAs($this->staffUser());

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'total' => 100,
            'balance' => 100,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));

        $response->assertOk();
        $response->assertSee('Pay (F12)');
        $response->assertSee('id="btn-credit-pay"', false);
    }

    public function test_credit_bill_staff_submit_opens_bill_and_starts_next_invoice(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);
        [$invoice, $line] = $this->creditBill();

        $response = $this->put(route('customer-invoices.update', $invoice), [
            'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
            'responsible_person_id' => $invoice->responsible_person_id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'credit_pay_after_save' => '1',
            'staff_password' => 'staff123',
            'lines' => [$line],
        ]);

        $response->assertRedirect(route('customer-invoices.create'));
        $response->assertSessionHas('status', 'Credit payment registered.');
        $response->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('posted', $invoice->state);
        $this->assertSame('posted', $invoice->status);
        $this->assertSame('not_paid', $invoice->payment_state);
        $this->assertEquals(500.0, (float) $invoice->balance);
        $this->assertSame($user->id, (int) $invoice->verified_by);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('cci-status-pill is-active">Open</span>', false);
        $edit->assertDontSee('cci-status-pill is-active">Paid</span>', false);
    }

    public function test_b2b_credit_bill_staff_submit_opens_bill_and_starts_next_invoice(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);
        [$invoice, $line] = $this->creditBill(true);

        $this->put(route('b2b-invoices.update', $invoice), [
            'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
            'responsible_person_id' => $invoice->responsible_person_id,
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'credit_pay_after_save' => '1',
            'staff_password' => 'staff123',
            'lines' => [$line],
        ])
            ->assertRedirect(route('b2b-invoices.create'))
            ->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('posted', $invoice->state);
        $this->assertSame('not_paid', $invoice->payment_state);
        $this->assertEquals(500.0, (float) $invoice->balance);
        $this->assertTrue((bool) $invoice->is_b2b_invoice);

        $edit = $this->get(route('b2b-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('cci-status-pill is-active">Open</span>', false);
        $edit->assertDontSee('cci-status-pill is-active">Paid</span>', false);
    }

    public function test_staff_password_is_required_to_open_bill(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);
        [$invoice, $line] = $this->creditBill();

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
                'responsible_person_id' => $invoice->responsible_person_id,
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'credit_pay_after_save' => '1',
                'lines' => [$line],
            ]);

        $response->assertSessionHasErrors('staff_password');
        $this->assertSame('draft', $invoice->fresh()->state);
        $this->assertNotSame('posted', $invoice->fresh()->state);
    }

    public function test_wrong_staff_password_does_not_open_bill(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);
        [$invoice, $line] = $this->creditBill();

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->put(route('customer-invoices.update', $invoice), [
                'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
                'responsible_person_id' => $invoice->responsible_person_id,
                'payment_mode' => 'credit',
                'gst_type' => 'minus',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'credit_pay_after_save' => '1',
                'staff_password' => 'wrong-password',
                'lines' => [$line],
            ]);

        $response->assertSessionHasErrors('staff_password');
        $this->assertSame('draft', $invoice->fresh()->state);
    }
}
