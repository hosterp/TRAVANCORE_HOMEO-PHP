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
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser'])
                ->where('is_packing_invoice', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'packing-slips.create',
            'showRoute' => 'packing-slips.show',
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
            'is_packing_invoice' => true,
            'packing_is_open' => true,
            'is_holding_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        return redirect()->route('packing-slips.edit', $invoice);
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $lines = $this->validatedLines($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => true,
            'packing_is_open' => true,
            'is_holding_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->service->allocateStockForInvoice($invoice->fresh('lines'));

        return redirect()->route('packing-slips.edit', $invoice)->with('status', 'Packing slip created.');
    }

    public function show(CustomerInvoice $packing_slip): View
    {
        $packing_slip->load(['customer', 'lines.medicine', 'responsiblePerson']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $packing_slip,
            'routePrefix' => 'packing-slips',
        ]);
    }

    public function edit(CustomerInvoice $packing_slip): View|RedirectResponse
    {
        if (! $packing_slip->is_packing_invoice) {
            return redirect()->route('customer-invoices.edit', $packing_slip);
        }

        $packing_slip->load('lines');

        return $this->form($packing_slip)->with('routePrefix', 'packing-slips');
    }

    public function update(Request $request, CustomerInvoice $packing_slip): RedirectResponse
    {
        $lines = $this->validatedLines($request);
        $packing_slip->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($packing_slip);

        $state = strtolower((string) $packing_slip->state);
        $packing_slip->update($this->validatedHeader($request) + [
            'is_packing_invoice' => true,
            'packing_is_open' => ! in_array($state, ['cancelled', 'moved_to_holding', 'moved'], true),
            'is_quotation_invoice' => false,
        ]);
        $packing_slip->lines()->delete();
        $packing_slip->unsetRelation('lines');
        $this->syncLines($packing_slip, $lines);
        $this->service->recalculate($packing_slip->fresh('lines'));
        $this->service->resyncStockAllocations($packing_slip->fresh('lines'), $previousAllocations);
        $this->markSaved($packing_slip);

        if ($holdRedirect = $this->holdAfterSaveIfRequested($request, $packing_slip)) {
            return $holdRedirect;
        }

        $redirect = redirect()->route('packing-slips.edit', $packing_slip)->with('status', 'Packing slip saved.');

        // F12: save then open print (not save-as-hold).
        if ($request->boolean('open_print')) {
            return $redirect->with('open_print', true);
        }

        if ($request->boolean('open_hold')) {
            return $redirect->with('open_hold', true);
        }

        return $redirect;
    }
}
