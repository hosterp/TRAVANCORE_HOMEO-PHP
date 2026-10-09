<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplierInvoicePayModalTest extends TestCase
{
    private function supplierId(): int
    {
        return (int) (PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Pay Modal Supplier '.uniqid()])->id);
    }

    public function test_edit_page_shows_pay_invoice_and_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'total' => 1050,
            'balance' => 1050,
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('Pay Invoice');
        $response->assertSee('Payment Amount');
        $response->assertSee('Register Payment');
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee('Staff Password');
        $response->assertSee('ENTER REMARKS', false);
        $response->assertSee('pay-open-password-wizard', false);
        $response->assertSee('name="staff_password"', false);
    }

    public function test_register_payment_requires_correct_staff_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 1000,
            'tax' => 50,
            'total' => 1050,
            'balance' => 1050,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'tax_amt' => 50,
            'grand_total' => 1050,
        ]);

        $payload = [
            'payment_amount' => 1050,
            'payment_mode' => 'cash',
            'cash_given' => 1100,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->displayNumber(),
            'remarks' => 'Paid at counter',
        ];

        $bad = $this->from(route('supplier-invoices.edit', $invoice))
            ->post(route('supplier-invoices.pay', $invoice), $payload + ['staff_password' => 'wrong']);

        $bad->assertRedirect(route('supplier-invoices.edit', $invoice));
        $bad->assertSessionHasErrors(['staff_password']);
        $this->assertSame('draft', $invoice->fresh()->state);

        $ok = $this->post(route('supplier-invoices.pay', $invoice), $payload + ['staff_password' => 'staff123']);
        $ok->assertRedirect(route('supplier-invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->state);
        $this->assertSame(0.0, (float) $invoice->balance);
        $this->assertSame('cash', $invoice->payment_mode);
        $this->assertSame(1050.0, (float) $invoice->payment_amount);
        $this->assertSame(1100.0, (float) $invoice->cash_given);
        $this->assertSame('Paid at counter', $invoice->remarks);
    }

    public function test_pay_succeeds_when_entry_stock_already_exists_for_line_uid(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $lineUid = (string) Str::uuid();

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 1000,
            'tax' => 50,
            'total' => 1050,
            'balance' => 1050,
        ]);

        $line = SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'tax_amt' => 50,
            'grand_total' => 1050,
            'line_uid' => $lineUid,
            'qr_payload' => 'SUPPLIER:'.$lineUid,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $line->medicine_id,
            'item_qty' => 10,
            'stock' => 10,
            'hold_qty' => 0,
            'stock_date' => now()->toDateString(),
            'mrp' => 100,
            'unit_price' => 100,
            'line_uid' => $lineUid,
        ]);

        $response = $this->post(route('supplier-invoices.pay', $invoice), [
            'payment_amount' => 1050,
            'payment_mode' => 'cash',
            'cash_given' => 1050,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->displayNumber(),
            'staff_password' => 'staff123',
            'remarks' => 'Retry after stock already created',
        ]);

        $response->assertRedirect(route('supplier-invoices.show', $invoice));
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame(1, EntryStock::query()->where('line_uid', $lineUid)->count());
    }
}
