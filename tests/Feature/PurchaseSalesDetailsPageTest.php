<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseSalesDetailsPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_sales_details_page_matches_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('stock.purchase-sales'));

        $response->assertOk();
        $response->assertSee('Purchase &amp; Sales Details', false);
        $response->assertSee('Search');
        $response->assertSee('+ New', false);
        $response->assertDontSee('Batch Details');
        $response->assertDontSee('Classification');
        $response->assertSee('Draft');
        $response->assertSee('Order');
        $response->assertSee('Purchased');
        $response->assertSee('Supplier');
        $response->assertSee('Product');
        $response->assertSee('Company');
        $response->assertSee('Potency');
        $response->assertSee('Packing');
        $response->assertSee('Group');
        $response->assertSee('Batch');
        $response->assertSee('From Date');
        $response->assertSee('To Date');
        $response->assertSee('Delivery Date (Invoices Only)');
        $response->assertSee('placeholder="DD/MM/YYYY"', false);
        $response->assertSee('rpt-date-input', false);
        $response->assertSee('report-date-picker.js', false);
        $response->assertSee('Type to filter…');
        $response->assertSee('list="psd-supplier-options"', false);
        $response->assertSee('list="psd-product-options"', false);
        $response->assertDontSee('<select id="psd-supplier"', false);
        $response->assertDontSee('type="date" name="date_from"', false);
        $response->assertSee('Purchase Details');
        $response->assertSee('Sales Details');
        $response->assertSee('Set filters and click Search.');
        $response->assertSee(route('stock.purchase-sales.create'), false);
        $response->assertDontSee(route('purchase-orders.create'), false);
    }

    public function test_purchase_sales_new_form_opens_without_po_link(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $response = $this->get(route('stock.purchase-sales.create'));

        $response->assertOk();
        $response->assertSee('New Purchase &amp; Sales Details', false);
        $response->assertSee('Draft');
        $response->assertDontSee('Classification');
        $response->assertDontSee(route('purchase-orders.create'), false);
        $response->assertSee(route('stock.purchase-sales'), false);
    }

    public function test_purchase_details_search_lists_supplier_invoice_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        [$supplier, $medicine, $potency, $packing, $company, $group] = $this->seedMasters('Purchase');

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'PSD-SI-'.uniqid(),
            'invoice_date' => '2026-08-14',
            'delivery_date' => '2026-08-15',
            'state' => 'posted',
        ]);

        $lineUid = (string) Str::uuid();
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'PUR BAT',
            'received_qty' => 10,
            'qty' => 10,
            'line_uid' => $lineUid,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'PUR BAT',
            'stock' => 9,
            'item_qty' => 10,
            'line_uid' => $lineUid,
        ]);

        $response = $this->get(route('stock.purchase-sales', [
            'search' => 1,
            'tab' => 'purchase',
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => '2026-08-13',
            'date_to' => '2026-08-14',
        ]));

        $response->assertOk();
        $purchaseLineId = SupplierInvoiceLine::query()
            ->where('supplier_invoice_id', $invoice->id)
            ->value('id');

        $response->assertSee($invoice->displayNumber());
        $response->assertSee($supplier->name);
        $response->assertSee($medicine->name);
        $response->assertSee('PUR BAT');
        $response->assertSee('10.00');
        $response->assertSee('9.00');
        $response->assertSee((string) $stock->id);
        $response->assertSee(route('supplier-invoices.edit', $invoice), false);
        $response->assertSee('Open supplier invoice', false);
        $response->assertSee('highlight_line='.$purchaseLineId, false);
        $response->assertSee('highlight_stock='.$stock->id, false);
    }

    public function test_sales_details_lists_sales_of_same_purchase_stock_id(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        [$supplier, $medicine, $potency, $packing, $company, $group] = $this->seedMasters('Linked');
        $customer = PharmacyCustomer::query()->create(['name' => 'PSD Customer '.uniqid()]);
        $lineUid = (string) Str::uuid();

        $purchaseInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'PSD-SI-'.uniqid(),
            'invoice_date' => '2026-08-14',
            'delivery_date' => '2026-08-14',
            'state' => 'posted',
        ]);
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $purchaseInvoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'LINK BAT',
            'received_qty' => 100,
            'qty' => 100,
            'line_uid' => $lineUid,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'LINK BAT',
            'stock' => 99,
            'item_qty' => 100,
            'line_uid' => $lineUid,
        ]);

        $otherStock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'batch' => 'OTHER BAT',
            'stock' => 5,
            'item_qty' => 5,
        ]);

        $saleInvoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RPSD-'.uniqid(),
            'invoice_date' => '2026-08-14',
            'total' => 100,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'posted',
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $saleInvoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'entry_stock_id' => $stock->id,
            'batch' => 'LINK BAT',
            'qty' => 1,
            'mrp' => 100,
            'total' => 100,
            'stock_in_hand' => 99,
        ]);

        $otherSale = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'ROTHER-'.uniqid(),
            'invoice_date' => '2026-08-14',
            'total' => 50,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'posted',
            'payment_state' => 'paid',
            'status' => 'posted',
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $otherSale->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'entry_stock_id' => $otherStock->id,
            'batch' => 'OTHER BAT',
            'qty' => 1,
            'mrp' => 50,
            'total' => 50,
        ]);

        $response = $this->get(route('stock.purchase-sales', [
            'search' => 1,
            'tab' => 'sales',
            'pharmacy_supplier_id' => $supplier->id,
            'date_from' => '2026-08-13',
            'date_to' => '2026-08-14',
        ]));

        $saleLineId = CustomerInvoiceLine::query()
            ->where('customer_invoice_id', $saleInvoice->id)
            ->value('id');

        $response->assertOk();
        $response->assertSee($saleInvoice->invoice_number);
        $response->assertSee($customer->name);
        $response->assertSee($medicine->name);
        $response->assertSee('LINK BAT');
        $response->assertSee((string) $stock->id);
        $response->assertSee(route('customer-invoices.edit', $saleInvoice), false);
        $response->assertSee('Open customer invoice', false);
        $response->assertSee('highlight_line='.$saleLineId, false);
        $response->assertSee('highlight_stock='.$stock->id, false);
        $response->assertDontSee($otherSale->invoice_number);
        $response->assertDontSee('OTHER BAT');
    }

    public function test_customer_invoice_edit_highlights_requested_line(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        [, $medicine, $potency, $packing, $company, $group] = $this->seedMasters('Highlight');
        $customer = PharmacyCustomer::query()->create(['name' => 'Highlight Customer '.uniqid()]);
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_number' => 'RHL-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'total' => 10,
            'balance' => 0,
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
        ]);
        $line = CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'qty' => 1,
            'mrp' => 10,
            'total' => 10,
        ]);

        $response = $this->get(route('customer-invoices.edit', [
            'customer_invoice' => $invoice,
            'highlight_line' => $line->id,
        ]));

        $response->assertOk();
        $response->assertSee('data-line-id="'.$line->id.'"', false);
        $response->assertSee('is-highlighted-line', false);
    }

    /**
     * @return array{0: PharmacySupplier, 1: PharmacyMedicine, 2: PharmacyPotency, 3: PharmacyPacking, 4: PharmacyCompany, 5: PharmacyGroup}
     */
    private function seedMasters(string $prefix): array
    {
        $supplier = PharmacySupplier::query()->create(['name' => $prefix.' Supplier '.uniqid()]);
        $group = PharmacyGroup::query()->create([
            'name' => $prefix.' Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => $prefix.' Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => $prefix.' Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => $prefix.' Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => $prefix.' Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
        ]);

        return [$supplier, $medicine, $potency, $packing, $company, $group];
    }
}
