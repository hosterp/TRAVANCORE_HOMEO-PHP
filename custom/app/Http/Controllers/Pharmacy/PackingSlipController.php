<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackingSlipController extends CustomerInvoiceController
{
    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'Packing Slips',
            'invoices' => CustomerInvoice::with('customer')
                ->where('is_packing_invoice', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'packing-slips.create',
            'showRoute' => 'packing-slips.show',
        ]);
    }

    public function create(): View
    {
        $invoice = new CustomerInvoice([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);

        return $this->form($invoice)->with('routePrefix', 'packing-slips');
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
            'is_holding_invoice' => false,
            'is_quotation_invoice' => false,
            'sequence_name' => 'PK/',
        ]);
        $this->syncLines($invoice, $request->input('lines', []));
        $this->service->recalculate($invoice);

        return redirect()->route('packing-slips.show', $invoice)->with('status', 'Packing slip created.');
    }

    public function show(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'lines.medicine']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $customerInvoice,
            'routePrefix' => 'packing-slips',
        ]);
    }

    public function edit(CustomerInvoice $customerInvoice): View|RedirectResponse
    {
        $customerInvoice->load('lines');

        return $this->form($customerInvoice)->with('routePrefix', 'packing-slips');
    }

    public function update(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $customerInvoice->update($this->validatedHeader($request) + [
            'is_packing_invoice' => true,
            'packing_is_open' => true,
        ]);
        $customerInvoice->lines()->delete();
        $this->syncLines($customerInvoice, $request->input('lines', []));
        $this->service->recalculate($customerInvoice);

        return redirect()->route('packing-slips.show', $customerInvoice)->with('status', 'Updated.');
    }
}
