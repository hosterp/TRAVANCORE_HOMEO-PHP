<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DiscardChangesTest extends TestCase
{
    use DatabaseTransactions;

    private function user(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }

    public function test_discard_form_is_outside_the_main_invoice_form(): void
    {
        $this->actingAs($this->user());

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();

        $html = $response->getContent();
        $mainFormStart = strpos($html, 'id="invoice-form"');
        $mainFormClose = strpos($html, '</form>', $mainFormStart);
        $discardForm = strpos($html, 'id="discard-changes-form"');

        $this->assertNotFalse($mainFormStart);
        $this->assertNotFalse($mainFormClose);
        $this->assertNotFalse($discardForm);
        $this->assertGreaterThan(
            $mainFormClose,
            $discardForm,
            'The discard form must not be nested inside #invoice-form.'
        );

        // Save must keep its header and line fields inside #invoice-form.
        $this->assertLessThan($mainFormClose, strpos($html, 'id="invoice-customer"'));
        $this->assertLessThan($mainFormClose, strpos($html, 'id="invoice-lines-body"'));
        $this->assertMatchesRegularExpression(
            '/<button[^>]*form="discard-changes-form"[^>]*id="btn-discard-changes"/',
            $html
        );
    }

    public function test_supplier_discard_form_is_outside_the_main_invoice_form(): void
    {
        $this->actingAs($this->user());

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();

        $html = $response->getContent();
        $mainFormStart = strpos($html, 'id="invoice-form"');
        $mainFormClose = strpos($html, '</form>', $mainFormStart);
        $discardForm = strpos($html, 'id="discard-form"');

        $this->assertNotFalse($mainFormStart);
        $this->assertNotFalse($mainFormClose);
        $this->assertNotFalse($discardForm);
        $this->assertGreaterThan(
            $mainFormClose,
            $discardForm,
            'The supplier discard form must not be nested inside #invoice-form.'
        );
        $this->assertMatchesRegularExpression(
            '/<button(?=[^>]*\bform="discard-form")(?=[^>]*\bid="btn-discard-invoice")[^>]*>/',
            $html
        );
    }

    public function test_fresh_draft_discard_deletes_invoice_and_lines(): void
    {
        $this->actingAs($this->user());

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 1,
            'mrp' => 10,
            'total' => 10,
        ]);

        $this->post(route('customer-invoices.discard', $invoice))
            ->assertRedirect(route('customer-invoices.index'));

        $this->assertDatabaseMissing('customer_invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('customer_invoice_lines', ['customer_invoice_id' => $invoice->id]);
    }

    public function test_saved_invoice_with_equal_created_and_updated_timestamps_is_kept(): void
    {
        $this->actingAs($this->user());

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        $timestamp = now()->subHour();
        $invoice->timestamps = false;
        $invoice->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
            'saved_at' => $timestamp,
        ])->saveQuietly();
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'qty' => 2,
            'mrp' => 10,
            'total' => 20,
        ]);

        $this->post(route('customer-invoices.discard', $invoice))
            ->assertRedirect(route('customer-invoices.index'))
            ->assertSessionHas('status', 'Changes discarded.');

        $this->assertDatabaseHas('customer_invoices', ['id' => $invoice->id]);
        $this->assertSame(1, $invoice->fresh()->lines()->count());
    }

    public function test_abandoned_draft_cleanup_deletes_only_old_unsaved_drafts(): void
    {
        $this->actingAs($this->user());

        $oldDraft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $oldDraft->timestamps = false;
        $oldDraft->forceFill(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)])->saveQuietly();

        $savedDraft = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'saved_at' => now()->subDays(2),
        ]);
        $savedDraft->timestamps = false;
        $savedDraft->forceFill(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)])->saveQuietly();

        $this->artisan('drafts:purge-abandoned')->assertSuccessful();

        $this->assertDatabaseMissing('customer_invoices', ['id' => $oldDraft->id]);
        $this->assertDatabaseHas('customer_invoices', ['id' => $savedDraft->id]);
    }

    public function test_saved_supplier_invoice_with_zero_lines_is_kept(): void
    {
        $this->actingAs($this->user());

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'saved_at' => now(),
        ]);

        $this->post(route('supplier-invoices.discard', $invoice))
            ->assertRedirect(route('supplier-invoices.index'))
            ->assertSessionHas('status', 'Changes discarded.');

        $this->assertDatabaseHas('supplier_invoices', ['id' => $invoice->id]);
    }
}
