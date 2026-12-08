<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierInvoiceCreateUiTest extends TestCase
{
    public function test_new_supplier_invoice_shows_odoo_fields(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->followingRedirects()->get(route('supplier-invoices.create'));
        $response->assertOk();
        $response->assertSee('Supplier Invoice');
        $this->assertMatchesRegularExpression('/\d{4}\/\d{4}-\d{2}/', $response->getContent());
        $response->assertDontSee('>NEW</span>', false);
        $response->assertSee('si-odoo-header', false);
        $response->assertSee('#1a8a34', false);
        $response->assertSee('#e8f5e9', false);
        $response->assertSee('--si-mint', false);
        $response->assertSee('si-id-field', false);
        $response->assertDontSee('si-page-logo', false);
        $response->assertSee('athurasramam-logo.jpg', false);
        $response->assertSee('pharmacy-topnav-brand', false);
        $response->assertDontSee('Clear Form');
        $response->assertDontSee('Save Draft');
        $response->assertSee('Save &amp; Continue', false);
        $response->assertSee('name="pharmacy_supplier_id"', false);
        $response->assertSee('id="invoice-supplier"', false);
        $response->assertSee('autofocus', false);
        $response->assertSee('Supplier *');
        $response->assertSee('id="invoice-supplier"', false);
        $response->assertSee('required', false);
        $response->assertSee('invoice-master-combobox', false);
        $response->assertSee('js-master-combobox-search', false);
        $response->assertSee('invoice-master-suggestions', false);
        $response->assertDontSee('Type to filter', false);
        $response->assertSee('PharmacyInvoiceMasterCombobox', false);
        $response->assertSee('invoice-master-combobox.js', false);
        $response->assertSee('masterFieldTarget', false);
        $response->assertSee('invoice-master-advance', false);
        $response->assertSee(route('masters.suppliers.quick-store'), false);
        $response->assertSee(route('masters.medicines.quick-store'), false);
        $response->assertSee(route('masters.potencies.quick-store'), false);
        $response->assertSee(route('masters.companies.quick-store'), false);
        $response->assertSee(route('masters.packings.quick-store'), false);
        $response->assertSee(route('masters.racks.quick-store'), false);
        $response->assertSee(route('masters.groups.quick-store'), false);
        $response->assertSee('id="invoice-supplier-search"', false);
        $response->assertSee('isRequiredEmpty', false);
        $response->assertSee('invoice-address', false);
        $response->assertSee('e.shiftKey', false);
        $response->assertSee("target.id === 'delivery-date'", false);
        $response->assertSee('js-line-medicine', false);
        $response->assertSee('js-line-disc', false);
        $response->assertSee('js-line-rack', false);
        $response->assertSee('line-select-wrap', false);
        $response->assertSee('line-select-caret', false);
        $response->assertSee('focusNextLineProduct', false);
        $response->assertSee('suggestionsListOpen', false);
        $response->assertSee('_masterSuggestionsList', false);
        $response->assertSee('moveFromLineField', false);
        $response->assertSee('moveBackFromLineField', false);
        $response->assertSee('openLineSelectList', false);
        $response->assertSee('bindLineSelectCarets', false);
        $response->assertSee('ArrowLeft', false);
        $response->assertSee('ArrowDown', false);
        $response->assertSee('showPicker', false);
        $response->assertSee('recalcInvoice', false);
        $response->assertSee('Invoice No *');
        $response->assertSee('id="supplier-invoice-no"', false);
        $response->assertSee('name="supplier_invoice_no"', false);
        $response->assertSee('placeholder="Supplier bill no" required', false);
        $response->assertSee('class="si-id-field"', false);
        $response->assertSee('#supplier-invoice-no', false);
        $response->assertSee('font-size: 1.55rem !important', false);
        $response->assertSee('min-height: 54px !important', false);
        $response->assertSee('grid-column: span 2', false);
        $response->assertSee('#supplier-invoice-no::placeholder', false);
        $response->assertSee('si-invoice-number-chip', false);
        $response->assertSee('.si-chip.si-invoice-number-chip', false);
        $response->assertSee('font-size: 1.35rem', false);
        // PO Number lists purchase orders on focus (typeable combobox, not locked <select>).
        $response->assertSee('PO Number');
        $response->assertSee('id="po-number"', false);
        $response->assertSee('name="po_number"', false);
        $response->assertSee('id="po-number-suggestions"', false);
        $response->assertSee('Click to list or type PO number', false);
        $response->assertDontSee('<select id="po-number"', false);
        $response->assertDontSee('— Select PO —');
        $response->assertSee('purchaseOrderOptionsUrl', false);
        $response->assertSee('refreshPurchaseOrders', false);
        $response->assertSee('loadPurchaseOrderLines', false);
        $response->assertSee('purchaseOrderCopyLinesUrlTpl', false);
        $response->assertSee('renderPoSuggestions', false);
        $response->assertSee('Address');
        $response->assertSee('name="address"', false);
        $response->assertSee('<textarea id="invoice-address"', false);
        $response->assertDontSee('name="supplier_state"', false);
        $response->assertDontSee('Statewise Number', false);
        $response->assertDontSee('data-state-code', false);
        $response->assertSee('Inv Date');
        $response->assertSee('Inv Amount');
        $response->assertSee('id="invoice-amount"', false);
        $response->assertSee('name="invoice_amount"', false);
        $response->assertSee('Previous Inv');
        $response->assertSee('name="previous_invoice"', false);
        $response->assertSee('id="previous-invoice"', false);
        $response->assertSee('previous-invoice', false);
        $response->assertSee('No earlier bills for this supplier', false);
        $response->assertSee('loadPreviousInvoiceLines', false);
        $response->assertSee('previous-options', false);
        $response->assertSee('copy-lines', false);
        $response->assertSee('Delivery Date');
        $response->assertSee('Invoice Lines');
        $response->assertSee('>Product *</th>', false);
        $response->assertSee('>Potency *</th>', false);
        $response->assertSee('>Company *</th>', false);
        $response->assertSee('>Batch</th>', false);
        $response->assertSee('>Pack *</th>', false);
        $response->assertSee('>Group *</th>', false);
        // Group is required like Product / Potency / Company / Pack.
        $response->assertSee('js-line-group js-line-required', false);
        $response->assertSee('>Mfd</th>', false);
        $response->assertSee('>Exp</th>', false);
        $response->assertSee('js-line-mfd', false);
        $response->assertSee('js-line-exp', false);
        $response->assertSee('js-month-year', false);
        $response->assertSee('formatMonthYearValue', false);
        $response->assertSee('1222', false);
        $response->assertSee('placeholder="MM/YYYY"', false);
        $response->assertDontSee('type="date" name="lines[0][exp]"', false);
        $response->assertSee('>Ord</th>', false);
        $response->assertSee('>Rec *</th>', false);
        $response->assertSee('js-line-required', false);
        $response->assertSee('validateRequiredLineFields', false);
        $response->assertSee('Product, Potency, Company, Pack and Group are required before saving.', false);
        $response->assertSee('background-color: #dcfce7', false);
        $response->assertSee('invoice-master-combobox:has(select.js-line-required)', false);
        // Optional line fields only take the yellow focus colour; they are not required.
        $response->assertSee('.js-line-batch:focus', false);
        $response->assertSee('.js-line-mfd:focus', false);
        $response->assertSee('.js-line-exp:focus', false);
        $response->assertSee('.js-line-disc:focus', false);
        $response->assertSee('.js-line-tax:focus', false);
        $response->assertSee('.js-line-hsn:focus', false);
        $response->assertSee('.js-line-rack:focus', false);
        $response->assertSee('>Free</th>', false);
        $response->assertSee('>Dis%</th>', false);
        $response->assertSee('>U Price</th>', false);
        $response->assertSee('name="lines[0][ordered_qty]"', false);
        $response->assertSee('name="lines[0][received_qty]"', false);
        $response->assertSee('name="lines[0][free_qty]"', false);
        $response->assertSee('applyFreeQtyToReceived', false);
        $response->assertSee('data-prev-free', false);
        $response->assertSee('name="lines[4][medicine_id]"', false);
        $response->assertSee('Bill Discount');
        $response->assertSee('Validated By');
        $response->assertSee('name="validated_by"', false);
        $response->assertSee('Remarks');
        $response->assertSee('id="invoice-remarks"', false);
        $response->assertSee('name="remarks"', false);
        $response->assertSee('Open Search');
        $response->assertSee('supplier-invoices/open-search', false);
        $response->assertSee('Discount Total');
        $response->assertSee('id="summary-subtotal"', false);
        $response->assertSee('id="summary-total"', false);
        $response->assertSee('Balance');
        $response->assertSee('Load Invoice Line');
        $response->assertSee('Add a line');
        $response->assertSee('copyCompanyFromPreviousLine', false);
        $response->assertSee('previousInvoiceLineRow', false);
        $response->assertSee('Company from previous line only after Product is entered', false);
        $response->assertSee('Discard');
        $response->assertSee('id="discard-form"', false);
        // A fresh draft can be discarded immediately, before any field changes.
        $response->assertSee('data-is-unsaved="1"', false);
        $response->assertSee('id="btn-discard-invoice"', false);
        $response->assertSee('isUnsavedDraft', false);
        $response->assertSee('Draft');
        $response->assertSee('>Paid</span>', false);
        $response->assertDontSee('>Posted</span>', false);
        $response->assertSee('Cancelled');
    }

    public function test_paid_invoice_opens_read_only_without_save_button(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Paid Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'paid',
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));

        $response->assertOk();
        $response->assertSee('data-readonly="1"', false);
        $response->assertSee('This invoice is paid and can no longer be edited.');
        $response->assertDontSee('id="btn-save-invoice"', false);
        $response->assertDontSee('Save &amp; Continue', false);
        $response->assertDontSee('id="btn-pay-invoice"', false);
    }

    public function test_new_button_shows_save_invoice_prompt(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->followingRedirects()->get(route('supplier-invoices.create'));

        $response->assertOk();
        $response->assertSee('id="si-new-warning"', false);
        $response->assertSee('Save this invoice?');
        $response->assertSee('id="si-new-warning-save"', false);
        $response->assertSee('name="nav_after_save"', false);
    }

    public function test_save_with_nav_after_save_opens_new_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'New Prompt Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'NEW-PROMPT-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'nav_after_save' => route('supplier-invoices.create', [], false),
            'lines' => [
                0 => array_merge($this->completeLineMasters(), [
                    'mrp' => 100,
                    'received_qty' => 1,
                    'ordered_qty' => 1,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ]),
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('supplier-invoices.create', [], false));
        $this->assertSame('NEW-PROMPT-1', $invoice->fresh()->supplier_invoice_no);
    }

    public function test_discard_deletes_draft_invoice(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->post(route('supplier-invoices.discard', $invoice));

        $response->assertRedirect(route('supplier-invoices.index'));
        $this->assertDatabaseMissing('supplier_invoices', ['id' => $invoice->id]);
    }

    public function test_discard_reuses_invoice_number_in_series(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $first = $this->get(route('supplier-invoices.create'));
        $draft = SupplierInvoice::query()->latest('id')->first();
        $this->assertNotNull($draft);
        $discardedNumber = $draft->pharmacy_inv_no;
        $first->assertRedirect(route('supplier-invoices.edit', $draft));

        $this->post(route('supplier-invoices.discard', $draft))
            ->assertRedirect(route('supplier-invoices.index'));

        $second = $this->get(route('supplier-invoices.create'));
        $reused = SupplierInvoice::query()->latest('id')->first();

        $this->assertNotNull($reused);
        $this->assertSame($discardedNumber, $reused->pharmacy_inv_no);
        $second->assertRedirect(route('supplier-invoices.edit', $reused));
    }

    public function test_create_generates_invoice_number_immediately(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('supplier-invoices.create'));
        $invoice = SupplierInvoice::query()->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertNotEmpty($invoice->pharmacy_inv_no);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', $invoice->pharmacy_inv_no);
        $response->assertRedirect(route('supplier-invoices.edit', $invoice));

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($invoice->pharmacy_inv_no)
            ->assertDontSee('>NEW</span>', false);
    }

    public function test_store_requires_supplier(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'invoice_date' => now()->toDateString(),
                'supplier_invoice_no' => 'BILL-1',
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['pharmacy_supplier_id' => 'Supplier is required.']);
    }

    public function test_store_requires_invoice_number(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Inv No Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'pharmacy_supplier_id' => $supplierId,
                'invoice_date' => now()->toDateString(),
                'supplier_invoice_no' => '',
            ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasErrors(['supplier_invoice_no' => 'Invoice No is required.']);
        $this->assertNull($invoice->fresh()->supplier_invoice_no);
    }

    /**
     * @return array{medicine_id:int,potency_id:int,company_id:int,packing_id:int,group_id:int}
     */
    private function completeLineMasters(): array
    {
        return [
            'medicine_id' => PharmacyMedicine::query()->value('id')
                ?? PharmacyMedicine::query()->create([
                    'name' => 'SI UI Med '.uniqid(),
                    'is_available' => true,
                    'can_be_sold' => true,
                    'can_be_purchased' => true,
                ])->id,
            'potency_id' => PharmacyPotency::query()->value('id')
                ?? PharmacyPotency::query()->create(['name' => 'SI UI Pot '.uniqid()])->id,
            'company_id' => PharmacyCompany::query()->value('id')
                ?? PharmacyCompany::query()->create(['name' => 'SI UI Co '.uniqid()])->id,
            'packing_id' => PharmacyPacking::query()->value('id')
                ?? PharmacyPacking::query()->create(['name' => 'SI UI Pack '.uniqid()])->id,
            'group_id' => PharmacyGroup::query()->value('id')
                ?? PharmacyGroup::query()->create([
                    'name' => 'SI UI Group '.uniqid(),
                    'tax' => 5,
                    'type' => 'medicine',
                ])->id,
        ];
    }

    public function test_remarks_persist_on_update_and_show_on_form_and_show_pages(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Remarks Supplier '.uniqid()])->id;

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'REMARK-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'bill_discount' => 0,
            'remarks' => 'Short expiry batch — verify before sale',
            'lines' => [
                0 => array_merge($this->completeLineMasters(), [
                    'mrp' => 100,
                    'received_qty' => 1,
                    'ordered_qty' => 1,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'u_price' => 100,
                ]),
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHasNoErrors();
        $this->assertSame('SHORT EXPIRY BATCH — VERIFY BEFORE SALE', $invoice->fresh()->remarks);

        $edit = $this->get(route('supplier-invoices.edit', $invoice));
        $edit->assertOk();
        $edit->assertSee('SHORT EXPIRY BATCH — VERIFY BEFORE SALE', false);

        // Show uses the same form layout as edit for non-cancelled bills.
        $show = $this->get(route('supplier-invoices.show', $invoice));
        $show->assertOk();
        $show->assertSee('invoice-form', false);
        $show->assertSee('id="invoice-remarks"', false);
        $show->assertSee('SHORT EXPIRY BATCH — VERIFY BEFORE SALE', false);
    }
}
