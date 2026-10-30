<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceNavConfirmTest extends TestCase
{
    use DatabaseTransactions;

    public function test_prev_next_links_prompt_to_save_or_discard_when_form_is_dirty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $first = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
            'billed_by' => $user->id,
        ]);
        $second = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
            'billed_by' => $user->id,
        ]);

        $response = $this->get(route('customer-invoices.edit', $second));
        $response->assertOk();
        $response->assertSee('js-cci-nav-link', false);
        $response->assertSee(route('customer-invoices.edit', $first), false);
        $response->assertSee('cci-nav-confirm-modal', false);
        $response->assertSee('Do you want to save this record, or discard this record', false);
        $response->assertSee('>Save this record</button>', false);
        $response->assertSee('>Discard this record</button>', false);
        $response->assertSee('setupPrevNextSavePrompt', false);
        $response->assertSee('Always confirm before leaving via Prev/Next', false);
        $response->assertSee('cci_nav_after_save', false);
    }
}
