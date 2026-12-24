<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DebitNoteController extends CustomerInvoiceController
{
    /**
     * Print a debit note. Override so the route-model binding parameter name
     * (`debit_note`) matches the method argument (avoids a blank preview).
     */
    public function print(CustomerInvoice $debit_note): Response|View|RedirectResponse
    {
        return parent::print($debit_note);
    }

    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" debit note was abandoned.
        $this->discardAbandonedNewBills('debit-note');

        return view('pharmacy.customer-invoices.index', [
            'title' => 'Debit Note',
            'invoices' => CustomerInvoice::with(['supplier', 'customer', 'sourceSupplierInvoice', 'billedByUser'])
                ->where('is_debit_note', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'debit-notes.create',
            'showRoute' => 'debit-notes.show',
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        // Only one open "New" debit note at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('debit-note');

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'plus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'is_credit_note' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'billed_by' => auth()->id(),
        ]);

        return redirect()->route('debit-notes.edit', $invoice)->with('fresh_bill', true);
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedDebitNoteHeader($request);
        $lines = $this->validatedLines($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_debit_note' => true,
            'is_credit_note' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->syncLines($invoice, $lines);

        try {
            $recalculated = $this->service->recalculate($invoice);
            $recalculated->update([
                'invoice_amount' => (float) $recalculated->total,
            ]);
            // Debit notes return goods to the supplier: deduct the returned qty
            // from the pharmacy's entry-stock batches (row-locked, once per save).
            $this->service->allocateStockForInvoice($recalculated);
        } catch (ValidationException $e) {
            return redirect()->route('debit-notes.edit', $invoice)
                ->withInput()->withErrors($e->errors());
        }

        $this->markSaved($invoice);

        return redirect()->route('debit-notes.edit', $invoice)->with('status', 'Debit note created.');
    }

    public function show(CustomerInvoice $debit_note): View
    {
        $debit_note->load([
            'supplier',
            'customer',
            'sourceSupplierInvoice',
            'doctor',
            'lines.medicine',
            'responsiblePerson',
        ]);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $debit_note,
            'routePrefix' => 'debit-notes',
        ]);
    }

    public function edit(CustomerInvoice $debit_note): View|RedirectResponse
    {
        if (! $debit_note->is_debit_note) {
            return redirect()->route('customer-invoices.edit', $debit_note);
        }

        // Posted + paid debit notes stay openable as a read-only form (Post/Pay hidden).
        $debit_note->load(['lines', 'supplier', 'sourceSupplierInvoice']);

        $suppliers = PharmacySupplier::query()->orderBy('name')->get(['id', 'name', 'address', 'mobile']);

        return $this->form($debit_note)->with([
            'routePrefix' => 'debit-notes',
            'suppliers' => $suppliers,
            'debitNoteSuppliers' => $suppliers,
            'supplierInvoices' => $this->supplierInvoicesForDebitNote(
                (int) (old('pharmacy_supplier_id', $debit_note->pharmacy_supplier_id) ?: 0)
            ),
        ]);
    }

    public function update(Request $request, CustomerInvoice $debit_note): RedirectResponse
    {
        // Pay (F12) posts pay_after_save on this form. Posted unpaid notes still need Pay
        // without rewriting lines (update is otherwise blocked for posted).
        if ($request->boolean('pay_after_save') && $debit_note->state === 'posted') {
            $fresh = $debit_note->fresh('lines') ?? $debit_note;
            $balance = round((float) ($fresh->balance ?? $fresh->total ?? 0), 2);
            if ($balance > 0) {
                $request->merge([
                    'payment_amount' => $balance,
                    'cash_given' => $request->input('cash_given', $balance),
                    'payment_mode' => $request->input('payment_mode', $fresh->payment_mode ?: 'cash'),
                    'payment_date' => $request->input('payment_date', now()->toDateString()),
                    'payment_ref' => $request->input('payment_ref', $fresh->displayNumber()),
                ]);
            }

            return $this->pay($request, $fresh);
        }

        if ($debit_note->state === 'posted' || $debit_note->state === 'cancelled') {
            return back()->withErrors(['state' => 'This debit note cannot be edited.']);
        }

        $lines = $this->validatedLines($request);
        $debit_note->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($debit_note);
        $header = $this->validatedDebitNoteHeader($request) + [
            'is_debit_note' => true,
            'is_credit_note' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ];

        try {
            // Reverse the stock previously deducted for this debit note, then
            // re-deduct for the (possibly changed) lines — one atomic edit.
            $this->service->releaseStockAllocations($previousAllocations, $debit_note->displayNumber());
            $debit_note->update($header);
            $debit_note->lines()->delete();
            $debit_note->unsetRelation('lines');
            $this->syncLines($debit_note, $lines);
            $recalculated = $this->service->recalculate($debit_note->fresh('lines'));
            $recalculated->update([
                'invoice_amount' => (float) $recalculated->total,
            ]);
            // Deduct the (possibly changed) returned qty from entry stock once.
            $this->service->allocateStockForInvoice($debit_note->fresh('lines'));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $this->markSaved($debit_note);

        // F12 / Pay password: save debit note, then register payment → Status Paid.
        if ($request->boolean('pay_after_save')) {
            $fresh = $debit_note->fresh('lines') ?? $debit_note;
            $balance = round((float) ($fresh->balance ?? $fresh->total ?? 0), 2);
            if ($balance > 0) {
                $request->merge([
                    'payment_amount' => $balance,
                    'cash_given' => $request->input('cash_given', $balance),
                    'payment_mode' => $request->input('payment_mode', $fresh->payment_mode ?: 'cash'),
                    'payment_date' => $request->input('payment_date', now()->toDateString()),
                    'payment_ref' => $request->input('payment_ref', $fresh->displayNumber()),
                ]);
            }

            return $this->pay($request, $fresh);
        }

        $redirect = redirect()->route('debit-notes.edit', $debit_note)->with('status', 'Debit note saved.');

        if ($request->boolean('open_hold')) {
            return $redirect->with('open_hold', true);
        }

        if ($request->boolean('open_pay')) {
            return $redirect->with('open_pay', true);
        }

        return $redirect;
    }

    public function post(Request $request, CustomerInvoice $debit_note): RedirectResponse
    {
        if (! $debit_note->is_debit_note) {
            return back()->withErrors(['state' => 'Not a debit note.']);
        }

        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Invalid Staff Password.',
            ]);
        }

        $this->service->recalculate($debit_note->fresh('lines'));
        $fresh = $debit_note->fresh();
        $mode = strtolower((string) ($fresh->payment_mode ?: 'cash'));
        // Cash/UPI/card/cheque settle on Post → list Status = Paid.
        $settledNow = in_array($mode, ['cash', 'upi', 'card', 'cheque'], true);

        $debit_note->update([
            'state' => 'posted',
            'status' => $settledNow ? 'paid' : 'posted',
            'payment_state' => $settledNow ? 'paid' : 'not_paid',
            'balance' => $settledNow ? 0.0 : (float) $fresh->total,
        ]);

        if ($settledNow) {
            // Keep the form visible (read-only) instead of jumping to the show page.
            return redirect()
                ->route('debit-notes.edit', $debit_note)
                ->with('status', 'Debit note posted. Status is Paid.');
        }

        return redirect()->route('debit-notes.index')
            ->with('status', 'Debit note posted.');
    }

    /**
     * Return lines from a supplier invoice for debit-note product returns.
     */
    public function supplierInvoiceLines(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplier_invoice_id' => ['required', 'exists:supplier_invoices,id'],
        ]);

        $invoice = SupplierInvoice::query()
            ->with(['supplier', 'lines.medicine', 'lines.potency', 'lines.company', 'lines.packing', 'lines.group', 'lines.rack'])
            ->findOrFail((int) $data['supplier_invoice_id']);

        $lines = $invoice->lines
            ->filter(fn (SupplierInvoiceLine $line) => $line->medicine_id)
            ->map(function (SupplierInvoiceLine $line) {
                $qty = (float) ($line->received_qty ?: $line->ordered_qty ?: $line->qty ?: 0);

                return [
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'batch' => $line->batch,
                    'mfg' => $line->mfd,
                    'exp' => optional($line->exp)->toDateString(),
                    'qty' => $qty,
                    'mrp' => (float) ($line->mrp ?? 0),
                    'discount_percent' => (float) ($line->discount_percent ?? 0),
                    'tax_percent' => (float) ($line->tax_percent ?? 5),
                    'unit_p' => (float) ($line->u_price ?? $line->mrp ?? 0),
                    'hsn' => $line->hsn,
                    'medicine' => $line->medicine?->name,
                    'potency' => $line->potency?->name,
                    'company' => $line->company?->name,
                    'packing' => $line->packing?->name,
                    'group' => $line->group?->name,
                    'rack' => $line->rack?->name,
                ];
            })
            ->values();

        return response()->json([
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->displayNumber(),
                'pharmacy_supplier_id' => $invoice->pharmacy_supplier_id,
                'supplier_name' => $invoice->supplier?->name,
                'address' => $invoice->address,
            ],
            'lines' => $lines,
        ]);
    }

    public function supplierInvoiceOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
        ]);

        $invoices = $this->supplierInvoicesForDebitNote((int) $data['pharmacy_supplier_id'])
            ->map(fn (SupplierInvoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->displayNumber(),
                'label' => $invoice->displayNumber()
                    .' · '.(optional($invoice->invoice_date)->format('d/m/Y') ?: '—')
                    .' · ₹'.number_format((float) $invoice->total, 2),
            ])
            ->values();

        return response()->json(['invoices' => $invoices]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDebitNoteHeader(Request $request): array
    {
        $header = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'source_supplier_invoice_id' => ['nullable', 'exists:supplier_invoices,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'discount_type' => ['nullable', 'in:percentage,amount'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'string', 'max:30'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0'],
            'previous_invoice' => ['nullable', 'string', 'max:100'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'expense' => ['nullable', 'numeric', 'min:0'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
            'expense_note' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ], [
            'pharmacy_supplier_id.required' => 'Supplier is required for debit notes.',
        ]);

        $header['expiry_medicine'] = $request->boolean('expiry_medicine');
        $header['product_search_enabled'] = $request->boolean('product_search_enabled');
        $header['discount_type'] = $header['discount_type'] ?? 'percentage';
        $header['discount_rate'] = $header['discount_rate'] ?? 0;
        $header['discount_total'] = $header['discount_total'] ?? 0;
        // Debit notes always use GST plus (supplier invoice maths).
        $header['gst_type'] = 'plus';
        $header['expense_amt'] = $header['expense_amt'] ?? ($header['expense'] ?? 0);
        $header['expense'] = $header['expense_amt'];
        $remark = $header['expense_note'] ?? ($header['remarks'] ?? null);
        unset($header['remarks']);
        $header['expense_note'] = isset($remark) ? trim((string) $remark) : null;
        if ($header['expense_note'] === '') {
            $header['expense_note'] = null;
        }
        $header['invoice_amount'] = $header['invoice_amount'] ?? 0;
        // Debit notes bind suppliers only — never a customer party.
        $header['pharmacy_customer_id'] = null;
        $header['source_customer_invoice_id'] = null;
        if ($request->user()) {
            $header['billed_by'] = $request->user()->id;
        }

        $supplierId = (int) $header['pharmacy_supplier_id'];
        $header['is_b2b_invoice'] = (bool) PharmacySupplier::query()->whereKey($supplierId)->value('is_b2b');

        $header['delivery_date'] = $this->normalizeDebitNoteDate($header['delivery_date'] ?? null);

        if (! empty($header['source_supplier_invoice_id'])) {
            $source = SupplierInvoice::query()->find((int) $header['source_supplier_invoice_id']);
            if (! $source || (int) $source->pharmacy_supplier_id !== $supplierId) {
                throw ValidationException::withMessages([
                    'source_supplier_invoice_id' => 'Selected previous invoice does not belong to this supplier.',
                ]);
            }
            $header['previous_invoice'] = ! empty($header['previous_invoice'])
                ? $header['previous_invoice']
                : $source->displayNumber();
        }

        return $header;
    }

    private function normalizeDebitNoteDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y'] as $format) {
            try {
                $carbon = Carbon::createFromFormat($format, $value);
                if ($carbon !== false && $carbon->format($format) === $value) {
                    return $carbon->toDateString();
                }
            } catch (\Throwable) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return Collection<int, SupplierInvoice>
     */
    private function supplierInvoicesForDebitNote(int $supplierId)
    {
        if ($supplierId <= 0) {
            return collect();
        }

        return SupplierInvoice::query()
            ->where('pharmacy_supplier_id', $supplierId)
            ->where('state', '!=', 'cancelled')
            ->whereHas('lines')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }
}
