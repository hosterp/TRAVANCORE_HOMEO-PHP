<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplierInvoicePayModalTest extends TestCase
{
    use DatabaseTransactions;

    private function supplierId(): int
    {
        return (int) (PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Pay Modal Supplier '.uniqid()])->id);
    }

    /**
     * @return array{medicine_id:int,potency_id:int,company_id:int,packing_id:int,group_id:int,mrp:float,received_qty:float,ordered_qty:float,free_qty:float,discount_percent:float,tax_percent:float,u_price:float}
     */
    private function completeLinePayload(): array
    {
        return [
            'medicine_id' => PharmacyMedicine::query()->value('id')
                ?? PharmacyMedicine::query()->create([
                    'name' => 'Pay Modal Med '.uniqid(),
                    'is_available' => true,
                    'can_be_sold' => true,
                    'can_be_purchased' => true,
                ])->id,
            'potency_id' => PharmacyPotency::query()->value('id')
                ?? PharmacyPotency::query()->create(['name' => 'Pay Modal Pot '.uniqid()])->id,
            'company_id' => PharmacyCompany::query()->value('id')
                ?? PharmacyCompany::query()->create(['name' => 'Pay Modal Co '.uniqid()])->id,
            'packing_id' => PharmacyPacking::query()->value('id')
                ?? PharmacyPacking::query()->create(['name' => 'Pay Modal Pack '.uniqid()])->id,
            'group_id' => PharmacyGroup::query()->value('id')
                ?? PharmacyGroup::query()->create([
                    'name' => 'Pay Modal Group '.uniqid(),
                    'tax' => 5,
                    'type' => 'medicine',
                ])->id,
            'mrp' => 100,
            'received_qty' => 1,
            'ordered_qty' => 1,
            'free_qty' => 0,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'u_price' => 100,
        ];
    }

    public function test_edit_page_opens_password_wizard_without_register_payment(): void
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
        $response->assertDontSee('Pay Invoice');
        $response->assertDontSee('Register Payment');
        $response->assertDontSee('Payment Amount');
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee('Staff Password');
        $response->assertSee('ENTER REMARKS', false);
        $response->assertSee('name="staff_password"', false);
        $response->assertSee('name="payment_amount"', false);
        $response->assertSee('openPasswordWizard();', false);
        $response->assertSee('focusStaffPasswordSoon', false);
        $response->assertSee('passwordHasFocus', false);
        $response->assertSee('clearFocusRetries', false);
        $response->assertSee('pharmacySupplierPayPasswordPending', false);
        $response->assertSee('js-open-pay-modal', false);
        $response->assertSee('pay_after_save', false);
        $response->assertSee('type="button" name="open_pay"', false);
        $response->assertSee(route('supplier-invoices.pay', $invoice), false);
        $response->assertSee('a failed Enter would reload the wizard and auto-open print', false);
        $response->assertDontSee('sessionStorage.setItem(printAfterPayStorageKey', false);
    }

    public function test_pay_after_save_marks_invoice_paid_and_opens_print(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'total' => 0,
            'balance' => 0,
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $this->supplierId(),
            'supplier_invoice_no' => 'PAY-AFTER-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'pay_after_save' => '1',
            'staff_password' => 'staff123',
            'payment_mode' => 'cash',
            'payment_date' => now()->toDateString(),
            'lines' => [
                0 => $this->completeLinePayload(),
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame(0.0, (float) $invoice->fresh()->balance);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('cci-status-pill is-active">Paid', false);
        $edit->assertSee('id="pay-print-overlay"', false);
    }

    public function test_show_page_pay_button_opens_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'total' => 500,
            'balance' => 500,
        ]);

        $response = $this->get(route('supplier-invoices.show', $invoice));
        $response->assertOk();
        $response->assertSee('js-open-pay-modal', false);
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee('Staff Password');
        $response->assertSee("querySelectorAll('.js-open-pay-modal')", false);
        $response->assertSee('id="summary-total"', false);
        $response->assertSee('id="summary-balance"', false);
        $response->assertSee(route('supplier-invoices.pay', $invoice), false);
    }

    public function test_pay_button_save_redirect_opens_password_wizard(): void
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

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $this->supplierId(),
            'supplier_invoice_no' => 'PAY-OPEN-1',
            'invoice_date' => now()->toDateString(),
            'open_pay' => '1',
            'lines' => [
                0 => $this->completeLinePayload(),
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHas('open_pay', true);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertDontSee('Register Payment');
        $edit->assertSee('Invoice Password Wizard');
        $edit->assertSee('openPasswordWizard();', false);
        $edit->assertSee('pharmacySupplierPayPasswordPending', false);
        $edit->assertSee('skipSupplierAutofocus', false);
        $edit->assertSee('focusStaffPasswordSoon', false);
        // Supplier search must not steal focus from the staff-password field.
        $this->assertStringNotContainsString(
            'id="invoice-supplier-search" autofocus',
            $edit->getContent()
        );
    }

    public function test_invalid_staff_password_reopens_wizard_without_supplier_autofocus(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->post(route('supplier-invoices.pay', $invoice), [
                'payment_amount' => 100,
                'payment_mode' => 'cash',
                'cash_given' => 100,
                'payment_date' => now()->toDateString(),
                'staff_password' => 'wrong',
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['staff_password']);
        $response->assertSessionMissing('print_after_pay_id');

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('Invalid Staff Password');
        $edit->assertSee('pay-staff-password-error', false);
        $edit->assertSee('focusStaffPasswordSoon', false);
        $edit->assertDontSee('sessionStorage.setItem(printAfterPayStorageKey', false);
        $this->assertStringNotContainsString(
            'id="invoice-supplier-search" autofocus',
            $edit->getContent()
        );
        $this->assertStringNotContainsString(
            'data-auto-print-path="/supplier-invoices/'.$invoice->id.'/print',
            $edit->getContent()
        );
    }

    public function test_register_payment_requires_correct_staff_password_then_opens_print(): void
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
            'cash_given' => 1050,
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
        $ok->assertRedirect(route('supplier-invoices.edit', $invoice));
        $ok->assertSessionHas('print_after_pay_id', $invoice->id);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->state);
        $this->assertSame(0.0, (float) $invoice->balance);
        $this->assertSame('cash', $invoice->payment_mode);
        $this->assertSame(1050.0, (float) $invoice->payment_amount);
        // ForceUppercaseInput stores remarks in uppercase.
        $this->assertSame('PAID AT COUNTER', $invoice->remarks);
        $this->assertSame($user->name, $invoice->validated_by);

        $after = $this->followRedirects($ok);
        $after->assertOk();
        $after->assertSee('cci-status-pill is-active">Paid', false);
        $after->assertSee('id="pay-print-overlay"', false);
        $after->assertSee('pay-print-overlay-print', false);
        $after->assertSee('pay-print-overlay-close', false);
        // Printing stays on the paid invoice instead of opening a new bill.
        $after->assertDontSee('Close / New Invoice', false);
        $after->assertDontSee('data-new-invoice-url', false);
        $after->assertSee('si_print_after_pay_id', false);
        $after->assertSee('/supplier-invoices/'.$invoice->id.'/print?html=1', false);
    }

    public function test_pay_sets_validated_by_to_logged_in_user_name(): void
    {
        $user = User::factory()->create([
            'name' => 'SI Validator '.uniqid(),
            'email' => 'si-validator-'.uniqid().'@homeo.local',
        ]);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'posted',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'balance' => 100,
        ]);

        $response = $this->post(route('supplier-invoices.pay', $invoice), [
            'payment_amount' => 100,
            'payment_mode' => 'cash',
            'cash_given' => 100,
            'payment_date' => now()->toDateString(),
            'payment_ref' => $invoice->displayNumber(),
            'staff_password' => 'staff123',
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame($user->name, $invoice->fresh()->validated_by);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('cci-status-pill is-active">Paid', false);
        $edit->assertSee('Validated By');
        $edit->assertSee('value="'.$user->name.'"', false);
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

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHas('print_after_pay_id', $invoice->id);
        $this->assertSame('paid', $invoice->fresh()->state);
        $this->assertSame(1, EntryStock::query()->where('line_uid', $lineUid)->count());
    }

    public function test_create_with_print_paid_opens_pay_print_overlay(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $paidId = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $this->supplierId(),
            'invoice_date' => now()->toDateString(),
            'state' => 'paid',
            'total' => 50,
            'balance' => 0,
        ])->id;

        $response = $this->get(route('supplier-invoices.create', ['print_paid' => $paidId]));
        $response->assertRedirect();
        $response->assertSessionHas('print_after_pay_id', $paidId);

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('id="pay-print-overlay"', false);
        $edit->assertSee('pay-print-overlay-print', false);
        $edit->assertSee('pay-print-overlay-close', false);
        $edit->assertDontSee('Close / New Invoice', false);
        $edit->assertDontSee('data-new-invoice-url', false);
        $edit->assertSee('/supplier-invoices/'.$paidId.'/print?html=1', false);
    }
}
