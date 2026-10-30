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
        $response->assertSee('custom dialog only', false);
        $response->assertSee('allowUnloadAndGo', false);
        $response->assertSee('pharmacyAllowUnload', false);
        $response->assertSee('pharmacyRevokeUnload', false);
        $response->assertSee('cci_nav_after_save', false);
        $response->assertSee('js-cci-nav-empty', false);
        $response->assertSee('cci-nav-empty-notice', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }

    public function test_oldest_invoice_prev_button_shows_no_records_notice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $oldest = CustomerInvoice::query()
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->orderBy('id')
            ->first();

        if (! $oldest) {
            $oldest = CustomerInvoice::query()->create([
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
        }

        $response = $this->get(route('customer-invoices.edit', $oldest));
        $response->assertOk();
        $response->assertSee('data-cci-nav-empty="prev"', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }
}
