<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PackingSlipFormUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_packing_form_credit_filter_lookups_doctor_and_no_expiry(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        $response = $this->get(route('packing-slips.edit', $invoice));
        $response->assertOk();
        $response->assertSee('PACKING SLIP');
        $response->assertSee('cci-invoice-number-chip', false);
        $response->assertSee($invoice->displayNumber(), false);
        // Green required-field / yellow focus pattern shared with supplier invoices.
        $response->assertSee('background-color: #dcfce7', false);
        $response->assertSee('td:has(input:focus)', false);
        $response->assertDontSee('Expiry Medicine');
        $response->assertDontSee('id="expiry-medicine"', false);
        $response->assertSee('id="packing-slip-picker"', false);
        $response->assertSee('id="packing-customer-invoice-picker"', false);
        $response->assertSee('data-caption="Select Packing Slip"', false);
        $response->assertSee('data-caption="Select Customer Invoice"', false);
        $response->assertDontSee('id="select-packing-slip-search"', false);
        $response->assertDontSee('id="select-customer-invoice-search"', false);
        $response->assertDontSee('id="select-packing-slip" class="cci-lookup-select"', false);
        $response->assertDontSee('data-customer-type="credit"', false);
        $response->assertDontSee('data-customer-type="all"', false);
        $response->assertDontSee('data-customer-type="b2b"', false);
        $response->assertSee(route('masters.doctors.quick-store'), false);
        $response->assertSee(route('masters.doctors.quick-update', ['doctor' => '__ID__']), false);
        $response->assertDontSee('Type to filter', false);
        $response->assertDontSee('data-create-url="'.route('masters.responsibles.quick-store').'"', false);
        $response->assertSee('pharmacyConfirmNavigate', false);
        $response->assertSee('packing-slip-picker', false);
        // Picking a packing slip or invoice asks save-or-discard before redirecting.
        $response->assertSee('confirmNavigateToBill(href)', false);
        $response->assertSee('js-open-hold-wizard', false);
        $response->assertSee('Product Search');
        $response->assertSee('name="product_search_enabled"', false);
        $response->assertDontSee('Move to Holding Invoice');
        $response->assertDontSee('data-customer-type="credit"', false);
    }

    public function test_packing_form_shows_import_from_packing_slip_status_after_hold(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'moved_to_holding',
            'status' => 'moved_to_holding',
            'is_packing_invoice' => true,
            'packing_is_open' => false,
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->get(route('packing-slips.edit', $invoice));
        $response->assertOk();
        $response->assertSee('Import from packing slip');
        $response->assertSee('cci-status-pill is-active">Import from packing slip', false);
    }

    public function test_save_as_hold_bill_keeps_packing_row_with_moved_to_holding_status(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);
        $originalNumber = $invoice->invoice_number;

        $this->post(route('customer-invoices.hold', $invoice), [
            'password' => 'staff123',
        ])->assertRedirect(route('holding-invoices.index'));

        $invoice->refresh();
        $this->assertTrue((bool) $invoice->is_packing_invoice);
        $this->assertTrue((bool) $invoice->is_holding_invoice);
        $this->assertFalse((bool) $invoice->packing_is_open);
        $this->assertSame('moved_to_holding', $invoice->state);
        $this->assertSame($originalNumber, $invoice->invoice_number);

        $tree = $this->get(route('packing-slips.index'));
        $tree->assertOk();
        $tree->assertSee('Import from packing slip');
        $tree->assertSee($invoice->displayNumber(), false);
        $tree->assertSee('ci-row-moved-to-holding', false);
    }

    public function test_save_as_hold_bill_after_save_requires_staff_password_not_login_password(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill([
            'staff_password' => Hash::make('HoldPin99'),
            'password' => Hash::make('LoginPass99'),
        ])->save();

        $this->actingAs($user);

        $staffHold = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        $this->put(route('packing-slips.update', $staffHold), [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'hold_after_save' => '1',
            'password' => 'HoldPin99',
            'staff_password' => 'HoldPin99',
            'lines' => [],
        ])->assertRedirect(route('holding-invoices.index'));

        $staffHold->refresh();
        $this->assertTrue((bool) $staffHold->is_holding_invoice);
        $this->assertSame('moved_to_holding', $staffHold->state);

        $loginHold = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        // The login password must not authorise a billing action.
        $this->from(route('packing-slips.edit', $loginHold))
            ->put(route('packing-slips.update', $loginHold), [
                'gst_type' => 'minus',
                'payment_mode' => 'cash',
                'invoice_date' => now()->toDateString(),
                'discount_type' => 'percentage',
                'discount_rate' => 0,
                'discount_total' => 0,
                'hold_after_save' => '1',
                'password' => 'LoginPass99',
                'lines' => [],
            ])
            ->assertRedirect(route('packing-slips.edit', $loginHold))
            ->assertSessionHasErrors('password');

        $loginHold->refresh();
        $this->assertFalse((bool) $loginHold->is_holding_invoice);
        $this->assertSame('draft', $loginHold->state);
    }

    public function test_save_as_hold_bill_wizard_marks_password_field_to_skip_uppercase(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        $this->get(route('packing-slips.edit', $invoice))
            ->assertOk()
            ->assertSee('id="hold-password-wizard-password"', false)
            ->assertSee('data-no-uppercase', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('ensureHiddenOnInvoiceForm(\'staff_password\'', false);
    }
}
