<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceVerifyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_verify_posts_invoice_with_staff_password_and_sets_verified_by(): void
    {
        $staffPassword = 'unique-staff-'.uniqid();
        $user = User::factory()->create([
            'name' => 'Verify Staff '.uniqid(),
            'email' => 'verify-staff-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-pass-'.uniqid()),
            'staff_password' => Hash::make($staffPassword),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'expense' => 0,
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'balance' => 0,
            'billed_by' => $user->id,
        ]);

        $this->actingAs($user);

        $form = $this->get(route('customer-invoices.edit', $invoice));
        $form->assertOk();
        $form->assertSee('js-open-verify-wizard', false);
        $form->assertSee('verify-password-wizard', false);
        $form->assertSee('name="password"', false);
        $form->assertSee('The person for this password is saved as Verified By.', false);
        $form->assertDontSee(route('customer-invoices.show', $invoice).'">Verify</a>', false);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => $staffPassword,
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');

        $fresh = $invoice->fresh();
        $this->assertSame('posted', $fresh->state);
        $this->assertNotNull($fresh->staff_verified_at);
        $this->assertSame($user->id, (int) $fresh->verified_by);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('Verified By');
        $edit->assertSee($user->name);
    }

    public function test_paid_unverified_invoice_shows_verify_button_and_stays_paid_after_verify(): void
    {
        $staffPassword = 'paid-staff-'.uniqid();
        $user = User::factory()->create([
            'name' => 'Paid Verifier '.uniqid(),
            'email' => 'paid-verifier-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-'.uniqid()),
            'staff_password' => Hash::make($staffPassword),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 100,
            'balance' => 0,
            'billed_by' => $user->id,
        ]);

        $this->actingAs($user);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('id="btn-verify-invoice"', false);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('name="return_prefix" value="customer-invoices"', false);

        $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => $staffPassword,
                'return_prefix' => 'b2b-invoices',
            ])
            ->assertRedirect(route('b2b-invoices.edit', $invoice));

        $fresh = $invoice->fresh();
        $this->assertSame('posted', $fresh->state);
        $this->assertSame('paid', $fresh->payment_state);
        $this->assertEqualsWithDelta(0, (float) $fresh->balance, 0.001);
        $this->assertEqualsWithDelta(100, (float) $fresh->total, 0.001);
        $this->assertNotNull($fresh->staff_verified_at);
        $this->assertSame($user->id, (int) $fresh->verified_by);

        $this->get(route('customer-invoices.edit', $invoice))
            ->assertOk()
            ->assertDontSee('id="btn-verify-invoice"', false);
    }

    public function test_verify_password_alone_sets_verified_by_to_password_owner(): void
    {
        $cashierPassword = 'cashier-staff-'.uniqid();
        $verifierPassword = 'verifier-staff-'.uniqid();

        $cashier = User::factory()->create([
            'name' => 'Cashier '.uniqid(),
            'email' => 'cashier-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-cashier-'.uniqid()),
            'staff_password' => Hash::make($cashierPassword),
        ]);

        $verifier = User::factory()->create([
            'name' => 'Verifier '.uniqid(),
            'email' => 'verifier-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-verifier-'.uniqid()),
            'staff_password' => Hash::make($verifierPassword),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'billed_by' => $cashier->id,
        ]);

        $this->actingAs($cashier);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => $verifierPassword,
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');

        $fresh = $invoice->fresh();
        $this->assertSame('posted', $fresh->state);
        $this->assertSame($verifier->id, (int) $fresh->verified_by);

        $edit = $this->get(route('customer-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee($verifier->name);
    }

    public function test_verify_password_wins_over_mismatched_staff_name(): void
    {
        $password = 'owner-staff-'.uniqid();
        $user = User::factory()->create([
            'name' => 'Verify Owner '.uniqid(),
            'email' => 'verify-owner-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-'.uniqid()),
            'staff_password' => Hash::make($password),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'billed_by' => $user->id,
        ]);

        $this->actingAs($user);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'staff_name' => 'Someone Else',
                'password' => $password,
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');
        $this->assertSame($user->id, (int) $invoice->fresh()->verified_by);
    }

    public function test_verify_rejects_invalid_staff_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Verify Staff Bad '.uniqid(),
            'email' => 'verify-bad-'.uniqid().'@homeo.local',
            'password' => Hash::make('login-'.uniqid()),
            'staff_password' => Hash::make('unique-bad-staff-'.uniqid()),
        ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'billed_by' => $user->id,
        ]);

        $this->actingAs($user);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => 'wrong-password',
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHasErrors('password');
        $this->assertSame('draft', $invoice->fresh()->state);
    }
}
