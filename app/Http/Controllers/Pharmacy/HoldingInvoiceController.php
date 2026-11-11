<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HoldingInvoiceController extends CustomerInvoiceController
{
    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'Holding Invoice',
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser'])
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
        ]);
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);
        $this->service->allocateStockForInvoice($invoice->fresh('lines'));

        return redirect()->route('holding-invoices.edit', $invoice)->with('status', 'Holding invoice created.');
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
        if (strtolower((string) $customerInvoice->state) === 'moved_to_holding') {
            return back()->withErrors(['state' => 'Invoices moved to holding are read-only.']);
        }

        $lines = $this->validatedLines($request);
        $customerInvoice->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($customerInvoice);
        $previousCustomerId = $customerInvoice->pharmacy_customer_id
            ? (int) $customerInvoice->pharmacy_customer_id
            : null;

        $customerInvoice->update($this->validatedHeader($request) + [
            'is_holding_invoice' => true,
            'holding_is_open' => $customerInvoice->holding_is_open && $customerInvoice->state !== 'moved',
        ]);
        $customerInvoice->lines()->delete();
        $customerInvoice->unsetRelation('lines');
        $this->syncLines($customerInvoice, $lines);
        $this->service->recalculate($customerInvoice->fresh('lines'));
        $this->service->syncCustomerCreditFromInvoice(
            $customerInvoice->fresh() ?? $customerInvoice,
            $previousCustomerId
        );
        $this->service->resyncStockAllocations($customerInvoice->fresh('lines'), $previousAllocations);

        $redirect = redirect()->route('holding-invoices.edit', $customerInvoice)->with('status', 'Invoice saved.');

        // F12: save then open staff-password confirmation (no Pay on holding).
        if ($request->boolean('open_holding_f12')) {
            return $redirect->with('open_holding_f12', true);
        }

        return $redirect;
    }

    /**
     * Confirm staff password after F12 save on a holding bill.
     */
    public function confirmSave(Request $request, CustomerInvoice $holding_invoice): RedirectResponse
    {
        if (! $holding_invoice->is_holding_invoice) {
            return back()->withErrors(['state' => 'Not a holding invoice.']);
        }

        $data = $request->validate(['password' => ['required', 'string']]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            return back()->withErrors(['password' => 'Invalid Staff Password.']);
        }

        return redirect()->route('holding-invoices.edit', $holding_invoice)
            ->with('status', 'Holding invoice confirmed.');
    }

    /**
     * Import open holding bill into a new cash/credit customer invoice (Odoo "Import to Invoice").
     */
    public function importToInvoice(Request $request, CustomerInvoice $holdingInvoice): RedirectResponse
    {
        if (! $holdingInvoice->is_holding_invoice) {
            return back()->withErrors(['import' => 'Not a holding invoice.']);
        }

        if (
            in_array($holdingInvoice->state, ['cancelled', 'moved'], true)
            || ! $holdingInvoice->holding_is_open
        ) {
            return back()->withErrors(['import' => 'This holding bill was already imported or is not open.']);
        }

        $data = $request->validate(['password' => ['required', 'string']]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            return back()->withErrors(['password' => 'Invalid Staff Password.']);
        }

        // Import the saved holding bill as-is (Save first if lines were edited).
        // Do not re-parse form lines here — that was trimming incomplete rows.
        try {
            $result = $this->service->importHoldingToCustomerInvoice($holdingInvoice->fresh('lines'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route('customer-invoices.edit', $result['invoice'])
            ->with('status', 'Holding bill imported to invoice '.$result['invoice']->displayNumber().'.');
    }
}
