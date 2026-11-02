<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceVerifyTest extends TestCase
{
    public function test_verify_posts_invoice_with_staff_name_and_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Verify Staff '.uniqid(),
                'password' => Hash::make('password'),
                'staff_password' => Hash::make('staff123'),
            ]);

        if (! $user->staff_password) {
            $user->forceFill(['staff_password' => Hash::make('staff123')])->save();
        }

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
        ]);

        $this->actingAs($user);

        $form = $this->get(route('customer-invoices.edit', $invoice));
        $form->assertOk();
        $form->assertSee('js-open-verify-wizard', false);
        $form->assertSee('verify-password-wizard', false);
        $form->assertSee('name="staff_name"', false);
        $form->assertDontSee(route('customer-invoices.show', $invoice).'">Verify</a>', false);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'staff_name' => $user->name,
                'password' => 'staff123',
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHas('status');

        $fresh = $invoice->fresh();
        $this->assertSame('posted', $fresh->state);
        $this->assertNotNull($fresh->staff_verified_at);
        $this->assertSame($user->id, (int) $fresh->verified_by);
    }

    public function test_verify_rejects_invalid_staff_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'name' => 'Verify Staff Bad '.uniqid(),
                'password' => Hash::make('password'),
                'staff_password' => Hash::make('staff123'),
            ]);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $this->actingAs($user);

        $response = $this->from(route('customer-invoices.edit', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'staff_name' => $user->name,
                'password' => 'wrong-password',
            ]);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $response->assertSessionHasErrors('password');
        $this->assertSame('draft', $invoice->fresh()->state);
    }
}
