<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceVerifyTest extends TestCase
{
    public function test_verify_posts_invoice_with_staff_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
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

        $response = $this->from(route('customer-invoices.show', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => 'staff123',
            ]);

        $response->assertRedirect(route('customer-invoices.show', $invoice));
        $response->assertSessionHas('status');

        $this->assertSame('posted', $invoice->fresh()->state);
        $this->assertNotNull($invoice->fresh()->staff_verified_at);
    }

    public function test_verify_rejects_invalid_staff_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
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

        $response = $this->from(route('customer-invoices.show', $invoice))
            ->post(route('customer-invoices.verify', $invoice), [
                'password' => 'wrong-password',
            ]);

        $response->assertRedirect(route('customer-invoices.show', $invoice));
        $response->assertSessionHasErrors('password');
        $this->assertSame('draft', $invoice->fresh()->state);
    }
}
