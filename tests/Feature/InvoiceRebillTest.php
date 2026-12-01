<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoiceRebillTest extends TestCase
{
    use DatabaseTransactions;

    private function staffUser(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);
    }

    private function paidInvoice(array $attributes = []): CustomerInvoice
    {
        return CustomerInvoice::query()->create(array_merge([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'paid',
            'payment_state' => 'paid',
            'total' => 120,
            'balance' => 0,
        ], $attributes));
    }

    public function test_rebill_reopens_paid_customer_invoice_as_draft_and_keeps_lines(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Rebill Medicine '.uniqid(),
            'can_be_sold' => true,
        ]);
        $invoice = $this->paidInvoice();
        $line = CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'RB1',
            'qty' => 2,
            'mrp' => 60,
            'unit_p' => 60,
            'unit_tp' => 60,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 120,
            'discount_percent' => 0,
        ]);

        $response = $this->post(route('customer-invoices.rebill', $invoice));

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('draft', $invoice->state);
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('not_paid', $invoice->payment_state);
        $this->assertSame(120.0, (float) $invoice->balance);
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame($line->id, $invoice->lines()->first()->id);
    }

    public function test_rebill_rejects_unpaid_invoice(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 50,
            'balance' => 50,
        ]);

        $this->from(route('customer-invoices.show', $invoice))
            ->post(route('customer-invoices.rebill', $invoice))
            ->assertSessionHasErrors('rebill');

        $this->assertSame('posted', $invoice->fresh()->state);
        $this->assertSame('not_paid', $invoice->fresh()->payment_state);
    }

    public function test_rebill_reopens_paid_b2b_invoice_as_draft(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'B2B Rebill Customer '.uniqid(),
            'is_b2b' => true,
        ]);
        $invoice = $this->paidInvoice([
            'pharmacy_customer_id' => $customer->id,
            'is_b2b_invoice' => true,
        ]);

        $this->post(route('b2b-invoices.rebill', $invoice))
            ->assertRedirect(route('b2b-invoices.edit', $invoice));

        $invoice->refresh();
        $this->assertSame('draft', $invoice->state);
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('not_paid', $invoice->payment_state);
        $this->assertSame(120.0, (float) $invoice->balance);
    }

    public function test_rebilled_invoice_still_appears_in_customer_invoice_report(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Report Medicine '.uniqid(),
            'can_be_sold' => true,
        ]);
        $invoice = $this->paidInvoice(['invoice_number' => 'RREP'.uniqid()]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'RP1',
            'qty' => 2,
            'mrp' => 60,
            'unit_p' => 60,
            'unit_tp' => 60,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 120,
            'discount_percent' => 0,
        ]);

        $this->post(route('customer-invoices.rebill', $invoice))->assertRedirect();

        $report = $this->get(route('reports.customer-invoices.print', [
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
            'html' => 1,
        ]));
        $report->assertOk();
        // Detailed report lists the bill line; it proves the rebilled invoice is still reportable.
        $report->assertSee($medicine->name, false);

        $print = $this->get(route('customer-invoices.print', ['customer_invoice' => $invoice, 'html' => 1]));
        $print->assertOk();
        $print->assertSee((string) $invoice->invoice_number, false);
    }

    public function test_discarding_a_rebilled_invoice_restores_the_paid_bill(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Rebill Discard Customer '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Rebill Discard Medicine '.uniqid(),
            'can_be_sold' => true,
        ]);
        $invoice = $this->paidInvoice([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RRD'.uniqid(),
            'verified_by' => $user->id,
            'staff_verified_at' => now(),
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'RD1',
            'qty' => 2,
            'mrp' => 60,
            'unit_p' => 60,
            'unit_tp' => 60,
            'tax_percent' => 0,
            'tax_amt' => 0,
            'total' => 120,
            'discount_percent' => 0,
        ]);

        $this->post(route('customer-invoices.rebill', $invoice))->assertRedirect();
        $this->assertSame('draft', $invoice->fresh()->state);
        $this->assertNotNull($invoice->fresh()->rebill_snapshot);

        $this->post(route('customer-invoices.discard', $invoice), [
            'redirect_to' => route('customer-invoices.index'),
        ])
            ->assertRedirect(route('customer-invoices.index'))
            ->assertSessionHas('status');

        $restored = $invoice->fresh();
        $this->assertNotNull($restored, 'Discarding a rebill must keep the bill.');
        $this->assertSame('posted', $restored->state);
        $this->assertSame('paid', $restored->status);
        $this->assertSame('paid', $restored->payment_state);
        $this->assertSame(0.0, (float) $restored->balance);
        $this->assertSame($user->id, (int) $restored->verified_by);
        $this->assertNull($restored->rebill_snapshot);
        $this->assertSame(1, $restored->lines()->count());
    }

    public function test_discarding_a_plain_draft_invoice_still_deletes_it(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'payment_state' => 'not_paid',
            'total' => 50,
            'balance' => 50,
        ]);

        $this->post(route('customer-invoices.discard', $invoice), [
            'redirect_to' => route('customer-invoices.index'),
        ])->assertRedirect(route('customer-invoices.index'));

        $this->assertNull($invoice->fresh());
    }

    public function test_rebill_button_shows_only_for_paid_sales_invoice(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $paid = $this->paidInvoice();
        $unpaid = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'total' => 50,
            'balance' => 50,
        ]);

        $paidPage = $this->get(route('customer-invoices.show', $paid));
        $paidPage->assertOk();
        $paidPage->assertSee('id="btn-rebill-invoice"', false);
        $paidPage->assertSee(route('customer-invoices.rebill', $paid), false);

        $paidEditPage = $this->get(route('customer-invoices.edit', $paid));
        $paidEditPage->assertOk();
        $paidEditPage->assertSee('id="btn-rebill-invoice"', false);
        // Rebill posts through its own form so the invoice form validation cannot block it.
        $paidEditPage->assertSee('form="rebill-invoice-form"', false);
        $paidEditPage->assertSee('id="rebill-invoice-form"', false);

        $unpaidPage = $this->get(route('customer-invoices.show', $unpaid));
        $unpaidPage->assertOk();
        $unpaidPage->assertDontSee('id="btn-rebill-invoice"', false);

        $unpaidEditPage = $this->get(route('customer-invoices.edit', $unpaid));
        $unpaidEditPage->assertOk();
        $unpaidEditPage->assertDontSee('id="btn-rebill-invoice"', false);
    }
}
