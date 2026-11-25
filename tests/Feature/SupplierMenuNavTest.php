<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Tests\TestCase;

class SupplierMenuNavTest extends TestCase
{
    public function test_supplier_invoices_menu_lists_odoo_submenu_items(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Supplier Invoices ▾', false);
        $home->assertSee('Supplier Bill Details');
        $home->assertSee('Purchase Order');
        $home->assertSee('Invoices ▾', false);
        $home->assertSee('supplier-invoices/bill-details', false);
        $home->assertSee('purchase-orders', false);

        $html = $home->getContent();
        $topnavStart = strpos($html, 'id="pharmacy-topnav"');
        $this->assertNotFalse($topnavStart);
        $topnavHtml = substr($html, $topnavStart, 16000);
        $homePos = strpos($topnavHtml, '</i> Home');
        $supplierPos = strpos($topnavHtml, '</i> Supplier Invoices');
        $invoicesPos = strpos($topnavHtml, '</i> Invoices');
        $this->assertNotFalse($homePos);
        $this->assertNotFalse($supplierPos);
        $this->assertNotFalse($invoicesPos);
        $this->assertTrue($homePos < $supplierPos, 'Home should appear before Supplier Invoices.');
        $this->assertTrue($supplierPos < $invoicesPos, 'Supplier Invoices should appear before Invoices.');
    }

    public function test_supplier_bill_details_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('supplier-invoices.bill-details'))
            ->assertOk()
            ->assertSee('Supplier Bill Details')
            ->assertDontSee('Color &amp; Status Reference', false)
            ->assertSee('Invoice Date')
            ->assertSee('Invoice No')
            ->assertSee('Supplier')
            ->assertSee('Company')
            ->assertSee('SEARCH...', false)
            ->assertSee('name="q"', false)
            // New opens Bill Details form (not the full Supplier Invoice editor).
            ->assertSee('btn-new', false)
            ->assertSee(route('supplier-invoices.bill-details.create'), false)
            ->assertDontSee('href="'.route('supplier-invoices.create').'"', false);
    }

    public function test_supplier_bill_details_form_uses_odoo_sheet_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => PharmacySupplier::query()->value('id')
                ?? PharmacySupplier::query()->create(['name' => 'Bill Details Supplier '.uniqid()])->id,
            'supplier_invoice_no' => '2323',
            'invoice_date' => '2026-04-23',
            'delivery_date' => '2026-04-23',
            'state' => 'paid',
            'remarks' => 'WEWEW',
            'total' => 100,
            'balance' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.bill-details.show', $invoice));
        $response->assertOk();
        $response->assertSee('odoo-form-sheet', false);
        $response->assertSee('si-bill-details-sheet', false);
        $response->assertSee('Invoice Date');
        $response->assertSee('23/04/2026', false);
        $response->assertSee('Invoice No');
        $response->assertSee('2323', false);
        $response->assertSee('Supplier');
        $response->assertSee('Remarks');
        $response->assertSee('WEWEW', false);
        $response->assertSee('Company');
        $response->assertSee('Delivery Date');
        $response->assertSee('Total Box');
        $response->assertDontSee('Invoice Lines');
        $response->assertDontSee('>Product</th>', false);
        $response->assertDontSee('Add a line');
        $response->assertSee('odoo-pager-count', false);
        $response->assertDontSee('summary-card', false);
    }

    public function test_bill_details_new_opens_bill_details_form_not_supplier_invoice_editor(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $company = PharmacyCompany::query()->create(['name' => 'Bill Details Company '.uniqid()]);

        $before = SupplierInvoice::query()->count();
        $response = $this->get(route('supplier-invoices.bill-details.create'));
        $invoice = SupplierInvoice::query()->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertSame($before + 1, SupplierInvoice::query()->count());
        $response->assertRedirect(route('supplier-invoices.bill-details.show', $invoice));

        $form = $this->get(route('supplier-invoices.bill-details.show', $invoice));
        $form->assertOk();
        $form->assertSee('Supplier Bill Details');
        $form->assertSee('>New</span>', false);
        $form->assertSee('name="supplier_invoice_no"', false);
        $form->assertSee('name="pharmacy_supplier_id"', false);
        $form->assertSee('si-bill-details-form', false);
        $form->assertDontSee('id="invoice-form"', false);
        // Company header list comes from the master table, not only from invoice lines.
        $form->assertSee('/masters/options/companies', false);
        $form->assertSee('data-list-all-on-focus="1"', false);
        $form->assertSee('>'.$company->name.'<', false);
        // Supplier is a typeahead combobox too, and Total Box is a fillable qty field.
        $form->assertSee('id="invoice-supplier-search"', false);
        $form->assertSee('name="total_box"', false);

        $supplier = PharmacySupplier::query()->create(['name' => 'Bill Details New '.uniqid()]);
        $this->put(route('supplier-invoices.bill-details.update', $invoice), [
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'BD-NEW-1',
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'remarks' => 'From bill details',
        ])->assertRedirect(route('supplier-invoices.bill-details.show', $invoice));

        $invoice->refresh();
        $this->assertSame($supplier->id, (int) $invoice->pharmacy_supplier_id);
        $this->assertSame('BD-NEW-1', $invoice->supplier_invoice_no);
        $this->assertSame('FROM BILL DETAILS', $invoice->remarks);

        $saved = $this->get(route('supplier-invoices.bill-details.show', $invoice));
        $saved->assertOk();
        $saved->assertSee('BD-NEW-1', false);
        $saved->assertDontSee('>New</span>', false);
    }

    public function test_purchase_order_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('purchase-orders.index'))
            ->assertOk()
            ->assertSee('Purchase Order')
            ->assertDontSee('Color &amp; Status Reference', false)
            ->assertSee('Reference')
            ->assertSee('Supplier')
            ->assertSee('Company')
            ->assertSee('Date From')
            ->assertSee('Date To')
            ->assertSee('Status')
            ->assertSee(route('purchase-orders.create'), false);

        $this->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('Purchase Order / /')
            ->assertSee('Stock Load')
            ->assertSee('Create Order')
            ->assertSee('Previous Purchase History')
            ->assertSee('id="po-history-open"', false)
            ->assertSee('id="po-history-modal"', false)
            ->assertSee('Draft')
            ->assertSee('Order')
            ->assertSee('Purchased')
            ->assertSee('Medicine')
            ->assertSee('Packing')
            ->assertSee('Potency')
            ->assertSee('Group')
            ->assertSee('>Stock</button>', false)
            ->assertSee('>Orders</button>', false)
            ->assertSee('>In Stock</th>', false)
            ->assertSee('>Sale Qty</th>', false)
            ->assertSee('>New Order</th>', false)
            ->assertSee('Add a line')
            ->assertSee('appendManualOrderLine', false)
            ->assertSee('Select a Supplier, set filters, and click Stock Load.');
    }
}
