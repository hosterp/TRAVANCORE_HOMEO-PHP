<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackingSlipController extends CustomerInvoiceController
{
    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" bill was abandoned.
        $this->discardAbandonedNewBills('packing');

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
        // Only one open "New" bill at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('packing');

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
            'is_credit_note' => false,
            'is_debit_note' => false,
            'is_b2b_invoice' => false,
            'billed_by' => auth()->id(),
        ]);

        // Keep post-confirm flash (print the saved slip) across this redirect.
        $redirect = redirect()->route('packing-slips.edit', $invoice)->with('fresh_bill', true);
        foreach (['status', 'success', 'print_after_pay_id'] as $flashKey) {
            if (session()->has($flashKey)) {
                $redirect->with($flashKey, session($flashKey));
            }
        }

        return $redirect;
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
        $this->markSaved($invoice);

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

        // F12 Save & Print: the password wizard submits the slip with its password.
        if ($request->boolean('confirm_packing_after_save')) {
            $password = (string) $request->input('password', '');
            if (! $request->user() || ! $request->user()->verifyStaffPassword($password)) {
                return back()
                    ->withInput($request->except('password'))
                    ->withErrors(['password' => 'Invalid Staff Password.'])
                    ->with('open_packing_f12', true);
            }

            return redirect()->route('packing-slips.create')
                ->with('status', 'Packing slip confirmed.')
                ->with('print_after_pay_id', $packing_slip->id);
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

    /**
     * Confirm staff password on a locked packing slip, print it and start the next one.
     */
    public function confirmSave(Request $request, CustomerInvoice $packing_slip): RedirectResponse
    {
        if (! $packing_slip->is_packing_invoice) {
            return back()->withErrors(['state' => 'Not a packing slip.']);
        }

        $data = $request->validate(['password' => ['required', 'string']]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            return back()->withErrors(['password' => 'Invalid Staff Password.']);
        }

        return redirect()->route('packing-slips.create')
            ->with('status', 'Packing slip confirmed.')
            ->with('print_after_pay_id', $packing_slip->id);
    }

    /**
     * Import an open packing slip into a new cash/credit customer invoice.
     */
    public function importToInvoice(Request $request, CustomerInvoice $packing_slip): RedirectResponse
    {
        if (! $packing_slip->is_packing_invoice) {
            return back()->withErrors(['import' => 'Not a packing slip.']);
        }

        if (in_array($packing_slip->state, ['cancelled', 'moved'], true) || ! $packing_slip->packing_is_open) {
            return back()->withErrors(['import' => 'This packing slip was already imported or is not open.']);
        }

        $data = $request->validate(['password' => ['required', 'string']]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            return back()->withErrors(['password' => 'Invalid Staff Password.']);
        }

        $packing_slip = $packing_slip->fresh('lines') ?? $packing_slip;

        if ($packing_slip->lines->isEmpty()) {
            return back()->withErrors(['import' => 'Add at least one product line before importing.']);
        }

        try {
            $result = $this->service->importPackingToCustomerInvoice($packing_slip);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route('customer-invoices.edit', $result['invoice'])
            ->with('status', 'Packing slip imported to invoice '.$result['invoice']->displayNumber().'.');
    }
}
