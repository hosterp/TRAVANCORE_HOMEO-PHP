<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use App\Support\DbCompat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class B2bInvoiceController extends CustomerInvoiceController
{
    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'B2B Tax Invoices',
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser'])
                ->b2bBills()
                ->tap(fn ($query) => DbCompat::orderByInvoiceNumberDesc($query))
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'b2b-invoices.create',
            'showRoute' => 'b2b-invoices.show',
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        return redirect()->route('b2b-invoices.edit', $invoice);
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $lines = $this->validatedLines($request);
        $invoice = CustomerInvoice::query()->create(array_merge($header, [
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]));
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);
        $this->service->allocateStockForInvoice($invoice->fresh('lines'));

        return redirect()->route('b2b-invoices.edit', $invoice)->with('status', 'B2B invoice created.');
    }

    public function show(CustomerInvoice $b2b_invoice): View
    {
        $b2b_invoice->load(['customer', 'lines.medicine', 'responsiblePerson']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $b2b_invoice,
            'routePrefix' => 'b2b-invoices',
        ]);
    }

    public function edit(CustomerInvoice $b2b_invoice): View|RedirectResponse
    {
        $b2b_invoice->load(['lines', 'customer']);

        if (! $b2b_invoice->isB2bBill()) {
            return redirect()->route('customer-invoices.edit', $b2b_invoice);
        }

        return $this->form($b2b_invoice)->with('routePrefix', 'b2b-invoices');
    }

    public function update(Request $request, CustomerInvoice $b2b_invoice): RedirectResponse
    {
        $lines = $this->validatedLines($request);
        $b2b_invoice->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($b2b_invoice);
        $previousCustomerId = $b2b_invoice->pharmacy_customer_id
            ? (int) $b2b_invoice->pharmacy_customer_id
            : null;

        // array_merge (not +): the sheet is a B2B bill even before a customer is picked.
        $b2b_invoice->update(array_merge($this->validatedHeader($request), [
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]));
        $b2b_invoice->lines()->delete();
        $b2b_invoice->unsetRelation('lines');
        $this->syncLines($b2b_invoice, $lines);
        $this->service->recalculate($b2b_invoice->fresh('lines'));
        $this->service->syncCustomerCreditFromInvoice(
            $b2b_invoice->fresh() ?? $b2b_invoice,
            $previousCustomerId
        );
        $this->service->resyncStockAllocations($b2b_invoice->fresh('lines'), $previousAllocations);

        return redirect()->route('b2b-invoices.edit', $b2b_invoice)->with('status', 'Invoice saved.');
    }
}
