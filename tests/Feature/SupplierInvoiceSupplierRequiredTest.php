<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierInvoiceSupplierRequiredTest extends TestCase
{
    public function test_cannot_save_invoice_without_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'total' => 0,
            'balance' => 0,
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'pharmacy_supplier_id' => '',
                'supplier_invoice_no' => 'NO-SUPPLIER-1',
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'bill_discount' => 0,
                'lines' => [],
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['pharmacy_supplier_id']);
        $this->assertNull($invoice->fresh()->pharmacy_supplier_id);
    }

    public function test_cannot_pay_invoice_without_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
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

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->post(route('supplier-invoices.pay', $invoice), [
                'payment_amount' => 1050,
                'payment_mode' => 'cash',
                'cash_given' => 1050,
                'payment_date' => now()->toDateString(),
                'payment_ref' => $invoice->displayNumber(),
                'staff_password' => 'staff123',
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['pay']);
        $this->assertSame('draft', $invoice->fresh()->state);
    }

    public function test_edit_page_blocks_pay_without_supplier_in_js(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('id="invoice-supplier"', false);
        $response->assertSee('id="invoice-supplier-search"', false);
        $response->assertSee('requireSupplierSelected', false);
        $response->assertSee('Select a supplier before paying this bill.', false);
        $response->assertSee('supplierIsSelected', false);
    }

    public function test_pay_succeeds_when_supplier_is_set(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => PharmacySupplier::query()->value('id'),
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

        $response = $this->post(route('supplier-invoices.pay', $invoice), [
            'payment_amount' => 1050,
            'payment_mode' => 'cash',
            'cash_given' => 1050,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->displayNumber(),
            'staff_password' => 'staff123',
        ]);

        $response->assertRedirect(route('supplier-invoices.create', ['print_paid' => $invoice->id]));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);
        $this->assertSame('paid', $invoice->fresh()->state);
    }
}
