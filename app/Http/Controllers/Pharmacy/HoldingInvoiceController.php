<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HoldingInvoiceController extends CustomerInvoiceController
{
    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'Holding Invoice',
            'invoices' => CustomerInvoice::with('customer')
                ->where('is_holding_invoice', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'holding-invoices.create',
            'showRoute' => 'holding-invoices.show',
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $invoice = new CustomerInvoice([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        return $this->form($invoice)->with('routePrefix', 'holding-invoices');
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $lines = $this->validatedLines($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'sequence_name' => 'HOLD/',
        ]);
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->service->allocateStockForInvoice($invoice->fresh('lines'));

        return redirect()->route('holding-invoices.show', $invoice)->with('status', 'Holding invoice created.');
    }

    public function show(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'lines.medicine', 'responsiblePerson']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $customerInvoice,
            'routePrefix' => 'holding-invoices',
        ]);
    }

    public function edit(CustomerInvoice $customerInvoice): View|RedirectResponse
    {
        $customerInvoice->load('lines');

        return $this->form($customerInvoice)->with('routePrefix', 'holding-invoices');
    }

    public function update(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $lines = $this->validatedLines($request);
        $customerInvoice->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($customerInvoice);

        $customerInvoice->update($this->validatedHeader($request) + [
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);
        $customerInvoice->lines()->delete();
        $customerInvoice->unsetRelation('lines');
        $this->syncLines($customerInvoice, $lines);
        $this->service->recalculate($customerInvoice->fresh('lines'));
        $this->service->resyncStockAllocations($customerInvoice->fresh('lines'), $previousAllocations);

        return redirect()->route('holding-invoices.edit', $customerInvoice)->with('status', 'Invoice saved.');
    }
}
