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

    public function test_new_created_invoice_prompts_to_save_or_discard_when_leaving(): void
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
        $response->assertSee('isNewCreatedNavInvoice = true', false);
        $response->assertSee('formDirtyForNav = !!isNewCreatedNavInvoice', false);
        $response->assertSee('shouldPromptBeforeLeave', false);
        $response->assertSee('markNavFormDirty', false);
        $response->assertSee('discardThenGo', false);
        $response->assertSee('saveThenGo', false);
        $response->assertSee('formLooksEmptyForDiscard', false);
        $response->assertSee('customer-invoices\/'.$latest->id.'\/discard', false);
        $response->assertSee('allowUnloadAndGo', false);
        $response->assertSee('pharmacyAllowUnload', false);
        $response->assertSee('pharmacyRevokeUnload', false);
        $response->assertSee('id="cci-nav-after-save"', false);
        $response->assertSee('name="nav_after_save"', false);
        $response->assertSee('js-cci-nav-empty', false);
        $response->assertSee('cci-nav-empty-notice', false);
        $response->assertSee('No records found', false);
        $response->assertSee('showNoRecordsNotice', false);
    }

    public function test_new_button_asks_to_save_or_discard_current_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $draft = $this->makeDraftInvoice($user);

        $response = $this->get(route('customer-invoices.edit', $draft));

        $response->assertOk();
        $response->assertSee('js-cci-nav-link', false);
        $response->assertSee('id="btn-new-invoice"', false);
        $response->assertSee('data-cci-nav-always-prompt="1"', false);
        $response->assertSee('href="'.route('customer-invoices.create').'"', false);
        $response->assertSee('Do you want to save this record, or discard this record', false);
        $response->assertSee('>Save this record</button>', false);
        $response->assertSee('>Discard this record</button>', false);
    }

    public function test_new_button_still_prompts_after_the_invoice_was_auto_saved(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        // Auto-save after a stock pick updates the row, so created_at !== updated_at
        // and the record no longer looks like a brand-new draft.
        $saved = $this->makeDraftInvoice($user);
        CustomerInvoice::query()->whereKey($saved->id)->update([
            'updated_at' => $saved->created_at->copy()->addMinutes(5),
        ]);
        $this->makeDraftInvoice($user);

        $this->get(route('customer-invoices.edit', $saved->fresh()))
            ->assertOk()
            ->assertSee('isNewCreatedNavInvoice = false', false)
            // Keep prompting for New regardless of the clean-record shortcut.
            ->assertSee('data-cci-nav-always-prompt="1"', false)
            ->assertSee("var forcePrompt = link.getAttribute('data-cci-nav-always-prompt') === '1';", false);
    }

    public function test_save_with_nav_after_save_redirects_to_previous_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $previous = $this->makeDraftInvoice($user);
        $latest = $this->makeDraftInvoice($user);

        $this->put(route('customer-invoices.update', $latest), [
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'nav_after_save' => route('customer-invoices.edit', $previous, false),
            'lines' => [],
        ])
            ->assertRedirect(route('customer-invoices.edit', $previous))
            ->assertSessionHas('status', 'Invoice saved.');
    }

    public function test_already_saved_clean_invoice_skips_leave_warning_until_edited(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $saved = $this->makeDraftInvoice($user);
        CustomerInvoice::query()->whereKey($saved->id)->update([
            'updated_at' => $saved->created_at->copy()->addMinutes(5),
        ]);
        $this->makeDraftInvoice($user);

        $response = $this->get(route('customer-invoices.edit', $saved->fresh()));
        $response->assertOk();
        $response->assertSee('isNewCreatedNavInvoice = false', false);
        $response->assertSee('formDirtyForNav = !!isNewCreatedNavInvoice', false);
        $response->assertSee('return formDirtyForNav;', false);
        $response->assertSee('markNavFormDirty', false);
        $response->assertSee('cci-nav-confirm-modal', false);
        $response->assertSee('>Save this record</button>', false);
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

    public function test_discard_deletes_draft_with_customer_and_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'DISCARD KEEP '.strtoupper(uniqid()),
            'phone' => '9000000202',
            'is_b2c' => true,
        ]);

        // A draft that already has a customer and a product line is still discarded,
        // so the next New invoice reuses the same number.
        $withLines = $this->makeDraftInvoice($user, [
            'pharmacy_customer_id' => $customer->id,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $withLines->id,
            'qty' => 1,
            'mrp' => 10,
            'unit_p' => 10,
            'total' => 10,
        ]);

        $discardedNumber = $withLines->invoice_number;

        $this->postJson(route('customer-invoices.discard', $withLines), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('customer_invoices', ['id' => $withLines->id]);
        $this->assertDatabaseMissing('customer_invoice_lines', ['customer_invoice_id' => $withLines->id]);
        // The number is free again, so the next New invoice reuses it.
        $this->assertSame($discardedNumber, CustomerInvoice::nextRegularInvoiceNumber());
    }

    public function test_discard_never_deletes_posted_bill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $posted = $this->makeDraftInvoice($user);
        $posted->update(['state' => 'posted', 'status' => 'posted']);

        $this->postJson(route('customer-invoices.discard', $posted), [
            'redirect_to' => '/customer-invoices',
        ])
            ->assertOk()
            ->assertJsonPath('deleted', false);

        $this->assertDatabaseHas('customer_invoices', ['id' => $posted->id]);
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
