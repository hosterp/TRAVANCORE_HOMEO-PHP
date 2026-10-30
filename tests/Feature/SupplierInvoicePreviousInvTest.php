<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoicePreviousInvTest extends TestCase
{
    public function test_previous_options_lists_supplier_bills_with_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');
        $otherSupplierId = PharmacySupplier::query()->where('id', '!=', $supplierId)->value('id') ?? $supplierId;

        $previous = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 1050,
            'balance' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $previous->id,
            'medicine_id' => null,
            'received_qty' => 10,
            'qty' => 10,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 5,
            'grand_total' => 1050,
        ]);

        $current = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'total' => 0,
            'balance' => 0,
        ]);

        $empty = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->getJson(route('supplier-invoices.previous-options', [
            'pharmacy_supplier_id' => $supplierId,
            'exclude_id' => $current->id,
        ]));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $previous->id,
            'number' => $previous->displayNumber(),
        ]);
        $ids = collect($response->json('invoices'))->pluck('id');
        $this->assertTrue($ids->contains($previous->id));
        $this->assertFalse($ids->contains($current->id));
        $this->assertFalse($ids->contains($empty->id));

        if ($otherSupplierId !== $supplierId) {
            $other = SupplierInvoice::query()->create([
                'pharmacy_supplier_id' => $otherSupplierId,
                'invoice_date' => now()->toDateString(),
                'state' => 'posted',
                'total' => 200,
            ]);
            SupplierInvoiceLine::query()->create([
                'supplier_invoice_id' => $other->id,
                'received_qty' => 1,
                'qty' => 1,
                'mrp' => 200,
                'u_price' => 200,
                'tax_percent' => 0,
                'grand_total' => 200,
            ]);

            $response = $this->getJson(route('supplier-invoices.previous-options', [
                'pharmacy_supplier_id' => $supplierId,
                'exclude_id' => $current->id,
            ]));
            $ids = collect($response->json('invoices'))->pluck('id');
            $this->assertFalse($ids->contains($other->id));
        }
    }

    public function test_copy_lines_returns_previous_bill_line_payload(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');

        $previous = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 1050,
            'balance' => 0,
        ]);

        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $previous->id,
            'batch' => 'B1',
            'mrp' => 100,
            'ordered_qty' => 10,
            'received_qty' => 10,
            'qty' => 10,
            'free_qty' => 0,
            'discount_percent' => 0,
            'u_price' => 100,
            'tax_percent' => 5,
            'grand_total' => 1050,
        ]);

        $response = $this->getJson(route('supplier-invoices.copy-lines', $previous));
        $response->assertOk();
        $response->assertJsonPath('invoice.id', $previous->id);
        $response->assertJsonPath('invoice.pharmacy_supplier_id', $supplierId);
        $response->assertJsonPath('lines.0.batch', 'B1');
        $response->assertJsonPath('lines.0.mrp', 100);
        $response->assertJsonPath('lines.0.received_qty', 10);
        $response->assertJsonPath('lines.0.tax_percent', 5);
    }

    public function test_edit_form_lists_previous_bills_for_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id');

        $previous = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 500,
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $previous->id,
            'received_qty' => 5,
            'qty' => 5,
            'mrp' => 100,
            'u_price' => 100,
            'tax_percent' => 0,
            'grand_total' => 500,
        ]);

        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $draft));
        $response->assertOk();
        $response->assertSee('data-id="'.$previous->id.'"', false);
        $response->assertSee($previous->displayNumber());
        $response->assertSee('Load Invoice Line');
    }

    public function test_previous_inv_shows_empty_message_when_supplier_has_no_earlier_bills(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplier = PharmacySupplier::query()->create(['name' => 'Solo Supplier '.uniqid()]);
        $draft = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $draft));
        $response->assertOk();
        $response->assertSee('— No earlier bills for this supplier —', false);
    }
}
