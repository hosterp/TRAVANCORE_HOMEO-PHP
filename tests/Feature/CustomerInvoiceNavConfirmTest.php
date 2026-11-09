<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerInvoiceNavConfirmTest extends TestCase
{
    use DatabaseTransactions;

    public function test_latest_invoice_prompts_to_save_or_discard_when_leaving(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $first = $this->makeDraftInvoice($user);
        $latest = $this->makeDraftInvoice($user);

        $response = $this->get(route('customer-invoices.edit', $latest));
        $response->assertOk();
        $response->assertSee('js-cci-nav-link', false);
        $response->assertSee(route('customer-invoices.edit', $first), false);
        $response->assertSee('cci-nav-confirm-modal', false);
        $response->assertSee('Do you want to save this record, or discard this record', false);
        $response->assertSee('>Save this record</button>', false);
        $response->assertSee('>Discard this record</button>', false);
        $response->assertSee('setupPrevNextSavePrompt', false);
        $response->assertSee('isLatestInvoiceRecord = true', false);
        $response->assertSee('shouldPromptBeforeLeave', false);
        $response->assertSee('discardThenGo', false);
        $response->assertSee('formLooksEmptyForDiscard', false);
        $response->assertSee('customer-invoices\/'.$latest->id.'\/discard', false);
        $response->assertSee('allowUnloadAndGo', false);
        $response->assertSee('pharmacyAllowUnload', false);
        $response->assertSee('pharmacyRevokeUnload', false);
        $response->assertSee('cci_nav_after_save', false);
        $response->assertSee('js-cci-nav-empty', false);
        $response->assertSee('cci-nav-empty-notice', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }

    public function test_older_invoice_skips_leave_warning(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $older = $this->makeDraftInvoice($user);
        $this->makeDraftInvoice($user);

        $this->get(route('customer-invoices.edit', $older))
            ->assertOk()
            ->assertSee('isLatestInvoiceRecord = false', false)
            ->assertSee('shouldPromptBeforeLeave', false);
    }

    public function test_discard_deletes_empty_untouched_draft(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $previous = $this->makeDraftInvoice($user);
        $empty = $this->makeDraftInvoice($user);

        $this->postJson(route('customer-invoices.discard', $empty), [
            'redirect_to' => route('customer-invoices.edit', $previous, false),
        ])
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('customer_invoices', ['id' => $empty->id]);
        $this->assertDatabaseHas('customer_invoices', ['id' => $previous->id]);
    }

    public function test_discard_keeps_existing_records_and_only_deletes_empty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'DISCARD KEEP '.strtoupper(uniqid()),
            'phone' => '9000000202',
            'is_b2c' => true,
        ]);

        $withCustomer = $this->makeDraftInvoice($user, [
            'pharmacy_customer_id' => $customer->id,
        ]);

        $this->postJson(route('customer-invoices.discard', $withCustomer), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', false);

        $this->assertDatabaseHas('customer_invoices', ['id' => $withCustomer->id]);

        $withLines = $this->makeDraftInvoice($user);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $withLines->id,
            'qty' => 1,
            'mrp' => 10,
            'unit_p' => 10,
            'total' => 10,
        ]);

        $this->postJson(route('customer-invoices.discard', $withLines), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', false);

        $this->assertDatabaseHas('customer_invoices', ['id' => $withLines->id]);

        // Saved once after create (existing record) even if still without lines — do not delete.
        $savedEmpty = $this->makeDraftInvoice($user);
        CustomerInvoice::query()->whereKey($savedEmpty->id)->update([
            'updated_at' => $savedEmpty->created_at->copy()->addMinutes(2),
        ]);

        $this->postJson(route('customer-invoices.discard', $savedEmpty->fresh()), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', false);

        $this->assertDatabaseHas('customer_invoices', ['id' => $savedEmpty->id]);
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
            $oldest = $this->makeDraftInvoice($user);
        }

        $response = $this->get(route('customer-invoices.edit', $oldest));
        $response->assertOk();
        $response->assertSee('data-cci-nav-empty="prev"', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDraftInvoice(User $user, array $overrides = []): CustomerInvoice
    {
        return CustomerInvoice::query()->create(array_merge([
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
        ], $overrides));
    }
}
