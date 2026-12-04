<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ModuleInvoiceDiscardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_module_drafts_render_a_single_discard_control(): void
    {
        $this->actingAs($this->user());

        foreach ($this->moduleInvoices() as $module) {
            $invoice = $this->makeDraft($module['flags']);

            $response = $this->get(route($module['route'].'.edit', $invoice));
            $response->assertOk();
            $response->assertSee('id="btn-discard-changes"', false);
            $response->assertSee('id="discard-changes-form"', false);
            $response->assertDontSee('id="btn-discard-invoice"', false);

            $this->assertSame(1, substr_count($response->getContent(), 'id="btn-cancel-invoice"'));
        }
    }

    public function test_discarding_fresh_module_drafts_deletes_them_and_returns_to_their_list(): void
    {
        $this->actingAs($this->user());

        foreach ($this->moduleInvoices() as $module) {
            $invoice = $this->makeDraft($module['flags']);

            $this->post(route('customer-invoices.discard', $invoice))
                ->assertRedirect(route($module['route'].'.index'));

            $this->assertDatabaseMissing('customer_invoices', ['id' => $invoice->id]);
        }
    }

    public function test_saving_a_customer_invoice_marks_it_saved_and_keeps_discard_changes_only(): void
    {
        $this->actingAs($this->user());

        $invoice = $this->makeDraft();

        $this->put(route('customer-invoices.update', $invoice), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'lines' => [],
        ])->assertRedirect(route('customer-invoices.edit', $invoice));

        $this->assertNotNull($invoice->fresh()->saved_at);

        $response = $this->get(route('customer-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('Discard changes? Your saved invoice will not be affected.', false);
    }

    /**
     * @return array<int, array{route: string, flags: array<string, bool>}>
     */
    private function moduleInvoices(): array
    {
        return [
            ['route' => 'holding-invoices', 'flags' => ['is_holding_invoice' => true]],
            ['route' => 'packing-slips', 'flags' => ['is_packing_invoice' => true]],
            ['route' => 'credit-notes', 'flags' => ['is_credit_note' => true]],
            ['route' => 'debit-notes', 'flags' => ['is_debit_note' => true]],
        ];
    }

    /**
     * @param  array<string, bool>  $flags
     */
    private function makeDraft(array $flags = []): CustomerInvoice
    {
        return CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ] + $flags);
    }

    private function user(): User
    {
        return User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
    }
}
