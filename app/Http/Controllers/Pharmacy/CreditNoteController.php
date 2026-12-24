<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Support\Auditing\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CreditNoteController extends CustomerInvoiceController
{
    /**
     * Print a credit note. Override so the route-model binding parameter name
     * (`credit_note`) matches the method argument (avoids a 404/blank preview).
     */
    public function print(CustomerInvoice $credit_note): Response|View|RedirectResponse
    {
        return parent::print($credit_note);
    }

    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" credit note was abandoned.
        $this->discardAbandonedNewBills('credit-note');

        return view('pharmacy.customer-invoices.index', [
            'title' => 'Credit Note',
            'invoices' => CustomerInvoice::with(['customer', 'supplier', 'sourceSupplierInvoice', 'billedByUser'])
                ->where('is_credit_note', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'credit-notes.create',
            'showRoute' => 'credit-notes.show',
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        // Only one open "New" credit note at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('credit-note');

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_credit_note' => true,
            'is_debit_note' => false,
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

        return redirect()->route('credit-notes.edit', $invoice)->with('fresh_bill', true);
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedCreditNoteHeader($request);
        $lines = $this->validatedLines($request);

        try {
            $invoice = DB::transaction(function () use ($header, $lines) {
                $invoice = CustomerInvoice::query()->create($header + [
                    'state' => 'draft',
                    'status' => 'draft',
                    'is_credit_note' => true,
                    'is_debit_note' => false,
                    'is_holding_invoice' => false,
                    'is_packing_invoice' => false,
                    'is_quotation_invoice' => false,
                ]);
                $this->syncLines($invoice, $lines);
                $fresh = $invoice->fresh('lines') ?? $invoice;
                $this->ensureCreditNoteReturnBatches($fresh);
                $fresh = $invoice->fresh('lines') ?? $invoice;
                $this->service->recalculate($fresh);
                // Sales return (credit note): returned qty already added via dedicated return batches above.

                return $invoice;
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $this->markSaved($invoice);

        return redirect()->route('credit-notes.edit', $invoice)->with('status', 'Credit note created.');
    }

    public function show(CustomerInvoice $credit_note): View
    {
        $credit_note->load([
            'customer',
            'supplier',
            'sourceSupplierInvoice',
            'doctor',
            'lines.medicine',
            'responsiblePerson',
        ]);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $credit_note,
            'routePrefix' => 'credit-notes',
        ]);
    }

    public function edit(CustomerInvoice $credit_note): View|RedirectResponse
    {
        if (! $credit_note->is_credit_note) {
            return redirect()->route('customer-invoices.edit', $credit_note);
        }

        // Posted + paid credit notes stay openable as a read-only form (Post/Pay hidden).
        $credit_note->load(['lines', 'customer', 'sourceSupplierInvoice']);

        return $this->form($credit_note)->with([
            'routePrefix' => 'credit-notes',
        ]);
    }

    public function update(Request $request, CustomerInvoice $credit_note): RedirectResponse
    {
        // Pay (F12) posts pay_after_save on this form. Posted unpaid notes still need Pay
        // without rewriting lines (update is otherwise blocked for posted).
        if ($request->boolean('pay_after_save') && $credit_note->state === 'posted') {
            $fresh = $credit_note->fresh('lines') ?? $credit_note;
            $balance = round(abs((float) ($fresh->balance ?? $fresh->total ?? 0)), 2);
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

        // Posted/open notes cannot rewrite lines — import uses the already-saved products.
        if ($request->boolean('import_after_save') && in_array($credit_note->state, ['posted', 'open'], true)) {
            return $this->importToInvoice($request, $credit_note);
        }

        if ($credit_note->state === 'posted' || $credit_note->state === 'cancelled') {
            return back()->withErrors(['state' => 'This credit note cannot be edited.']);
        }

        $lines = $this->validatedLines($request);
        $credit_note->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($credit_note);
        $header = $this->validatedCreditNoteHeader($request) + [
            'is_credit_note' => true,
            'is_debit_note' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ];

        try {
            DB::transaction(function () use ($credit_note, $header, $lines, $previousAllocations): void {
                // Remove the dedicated return batches created by the previous lines.
                foreach (array_keys($previousAllocations) as $stockId) {
                    $stock = EntryStock::query()->lockForUpdate()->find((int) $stockId);
                    if (! $stock) {
                        continue;
                    }
                    $before = (float) $stock->stock;
                    $stock->delete();
                    AuditLogger::stock($stock, 'stock_delete', $before, 0.0, 'Credit note updated: old return batch removed', $credit_note->displayNumber());
                }
                $credit_note->update($header);
                $credit_note->lines()->delete();
                $credit_note->unsetRelation('lines');
                $this->syncLines($credit_note, $lines);
                $fresh = $credit_note->fresh('lines');
                $this->ensureCreditNoteReturnBatches($fresh);
                $fresh = $credit_note->fresh('lines');
                $this->service->recalculate($fresh);
                // Sales return (credit note): returned qty already added via dedicated return batches above.
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $this->markSaved($credit_note);

        // F12 / Pay password: save credit note, then register payment → Status Paid.
        if ($request->boolean('pay_after_save')) {
            $fresh = $credit_note->fresh('lines') ?? $credit_note;
            $balance = round(abs((float) ($fresh->balance ?? $fresh->total ?? 0)), 2);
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

        // Import to Invoice wizard: persist current form lines first, then copy onto a cash/credit bill.
        if ($request->boolean('import_after_save')) {
            return $this->importToInvoice($request, $credit_note->fresh('lines') ?? $credit_note);
        }

        if ($holdRedirect = $this->holdAfterSaveIfRequested($request, $credit_note)) {
            return $holdRedirect;
        }

        $redirect = redirect()->route('credit-notes.edit', $credit_note)->with('status', 'Credit note saved.');

        if ($request->boolean('open_pay')) {
            return $redirect->with('open_pay', true);
        }

        if ($request->boolean('open_hold')) {
            return $redirect->with('open_hold', true);
        }

        return $redirect;
    }

    /**
     * Import credit note into a new cash/credit customer invoice (staff password required).
     */
    public function importToInvoice(Request $request, CustomerInvoice $credit_note): RedirectResponse
    {
        if (! $credit_note->is_credit_note) {
            return back()->withErrors(['state' => 'Not a credit note.']);
        }

        if ($credit_note->state === 'cancelled') {
            return back()->withErrors(['state' => 'Cancelled credit notes cannot be imported.']);
        }

        if (in_array($credit_note->state, ['moved_to_holding', 'moved'], true)) {
            return back()->withErrors(['import' => 'This credit note was already imported.']);
        }

        $password = trim((string) $request->input('password', $request->input('staff_password', '')));
        if ($password === '') {
            return back()->withErrors(['password' => 'Staff password is required.']);
        }

        if (! $request->user() || ! $request->user()->verifyStaffPassword($password)) {
            return back()->withErrors(['password' => 'Invalid Staff Password.']);
        }

        $credit_note = $credit_note->fresh('lines') ?? $credit_note;

        if ($credit_note->lines->isEmpty()) {
            return back()->withErrors(['import' => 'Add at least one product line before importing.']);
        }

        try {
            $invoice = DB::transaction(function () use ($credit_note) {
                $invoice = CustomerInvoice::query()->create([
                    'pharmacy_customer_id' => $credit_note->pharmacy_customer_id,
                    'phone_no' => $credit_note->phone_no,
                    'address' => $credit_note->address,
                    'gst_type' => $credit_note->gst_type ?: 'minus',
                    'payment_mode' => $credit_note->payment_mode ?: 'cash',
                    'responsible_person_id' => $credit_note->responsible_person_id,
                    'pharmacy_doctor_id' => $credit_note->pharmacy_doctor_id,
                    'discount_category_id' => $credit_note->discount_category_id,
                    'discount_type' => $credit_note->discount_type ?: 'percentage',
                    'discount_rate' => $credit_note->discount_rate ?: 0,
                    'discount_total' => $credit_note->discount_total ?: 0,
                    'expense' => 0,
                    'expense_amt' => 0,
                    'expense_note' => $credit_note->expense_note,
                    'product_search_enabled' => (bool) $credit_note->product_search_enabled,
                    'invoice_date' => now()->toDateString(),
                    'state' => 'draft',
                    'status' => 'draft',
                    'is_credit_note' => false,
                    'is_debit_note' => false,
                    'is_holding_invoice' => false,
                    'is_packing_invoice' => false,
                    'is_quotation_invoice' => false,
                    'is_b2b_invoice' => false,
                    'billed_by' => auth()->id(),
                ]);

                // Copy saved lines as-is (same approach as holding import) so products always land on the bill.
                foreach ($credit_note->lines as $line) {
                    $invoice->lines()->create([
                        'medicine_id' => $line->medicine_id,
                        'potency_id' => $line->potency_id,
                        'company_id' => $line->company_id,
                        'packing_id' => $line->packing_id,
                        'group_id' => $line->group_id,
                        'rack_id' => $line->rack_id,
                        'entry_stock_id' => $line->entry_stock_id,
                        'stock_in_hand' => $line->stock_in_hand,
                        'stock_allocated' => true,
                        'batch' => $line->batch,
                        'mfg' => $line->mfg,
                        'exp' => $line->exp,
                        'qty' => abs((float) $line->qty),
                        'mrp' => $line->mrp,
                        'discount_percent' => $line->discount_percent,
                        'tax_percent' => $line->tax_percent,
                        'unit_tp' => $line->unit_tp,
                        'unit_p' => $line->unit_p,
                        'tax_amt' => abs((float) ($line->tax_amt ?? 0)),
                        'total' => abs((float) ($line->total ?? 0)),
                        'hsn' => $line->hsn,
                    ]);
                }

                $this->service->recalculate($invoice->fresh('lines'));

                $credit_note->update([
                    'state' => 'moved_to_holding',
                    'status' => 'moved_to_holding',
                ]);

                return $invoice->fresh('lines') ?? $invoice;
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('customer-invoices.edit', $invoice)
            ->with('status', 'Credit note imported to invoice '.$invoice->displayNumber().'.');
    }

    public function post(Request $request, CustomerInvoice $credit_note): RedirectResponse
    {
        if (! $credit_note->is_credit_note) {
            return back()->withErrors(['state' => 'Not a credit note.']);
        }

        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! $request->user() || ! $request->user()->verifyStaffPassword($data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Invalid Staff Password.',
            ]);
        }

        // Stock for sales returns is deducted on draft save (same as sales invoices).
        $this->service->recalculate($credit_note->fresh('lines'));
        $credit_note->update([
            'state' => 'posted',
            'status' => 'posted',
            'balance' => (float) $credit_note->fresh()->total,
        ]);

        return redirect()->route('credit-notes.index')
            ->with('status', 'Credit note posted.');
    }

    /**
     * Credit-note return: ensure every returned line is backed by a stock batch.
     * Lines already linked to a batch keep it; lines without one (manual grid
     * entry) get a new entry_stock row created on the current date with the
     * returned qty, so the returned product is added to inventory.
     */
    protected function ensureCreditNoteReturnBatches(CustomerInvoice $invoice): void
    {
        $invoice->loadMissing('lines');

        foreach ($invoice->lines as $line) {
            if ((float) $line->qty <= 0) {
                continue;
            }

            if (! $line->medicine_id && ! $line->entry_stock_id) {
                continue;
            }

            // Credit note returns create a dedicated return stock batch on the
            // current date, so the returned qty shows as its own stock row.
            $medicineId = $line->medicine_id;
            if (! $medicineId && $line->entry_stock_id) {
                $medicineId = EntryStock::query()->find($line->entry_stock_id)?->medicine_id;
            }
            if (! $medicineId) {
                continue;
            }

            $stock = EntryStock::query()->create([
                'medicine_id' => $medicineId,
                'potency_id' => $line->potency_id,
                'packing_id' => $line->packing_id,
                'company_id' => $line->company_id,
                'group_id' => $line->group_id,
                'rack_id' => $line->rack_id,
                'item_qty' => (float) $line->qty,
                'stock' => (float) $line->qty,
                'hold_qty' => 0,
                'stock_date' => $invoice->invoice_date ?: now()->toDateString(),
                'mrp' => (float) ($line->mrp ?? 0),
                'unit_price' => (float) ($line->unit_p ?? $line->mrp ?? 0),
                'batch' => $line->batch,
                'mfd_date' => $line->mfg,
                'exp_date' => $line->exp,
                'hsn_code' => $line->hsn,
                'gst_percent' => (float) ($line->tax_percent ?? 0),
            ]);

            AuditLogger::stock($stock, 'stock_in', 0.0, (float) $stock->stock, 'Credit note: return batch created', $invoice->displayNumber());

            $line->entry_stock_id = $stock->id;
            $line->save();
        }
    }

    /**
     * Delete a credit-note line: the stock it ADDED (a dedicated return
     * batch) must be removed from the stock entry too.
     */
    public function restockLines(Request $request, CustomerInvoice $credit_note): JsonResponse
    {
        $state = strtolower((string) $credit_note->state);
        $paymentState = strtolower((string) ($credit_note->payment_state ?? ''));
        if ($state === 'cancelled' || $state === 'paid' || $paymentState === 'paid' || $state === 'moved_to_holding') {
            return response()->json(['restored' => 0, 'skipped' => [], 'message' => 'Invoice is read-only.'], 423);
        }

        $data = $request->validate([
            'line_ids' => ['required', 'array'],
            'line_ids.*' => ['integer'],
        ]);

        $lineIds = array_values(array_unique(array_map('intval', $data['line_ids'])));
        $restocked = 0;
        $skipped = [];

        DB::transaction(function () use ($credit_note, $lineIds, &$restocked, &$skipped): void {
            foreach ($lineIds as $lineId) {
                $line = $credit_note->lines()->lockForUpdate()->find($lineId);
                if (! $line) {
                    $skipped[] = $lineId;

                    continue;
                }

                // Credit notes create a dedicated return stock batch per line.
                // Deleting the line removes that batch from the stock entry.
                if ($line->entry_stock_id && (float) $line->qty > 0) {
                    $stock = EntryStock::query()->lockForUpdate()->find((int) $line->entry_stock_id);
                    if ($stock) {
                        $before = (float) $stock->stock;
                        $stock->delete();
                        AuditLogger::stock($stock, 'stock_delete', $before, 0.0, 'Credit note line removed: return batch removed', $credit_note->displayNumber());
                    }
                }

                $line->delete();
                $restocked += 1;
            }

            if ($restocked > 0) {
                $this->service->recalculate($credit_note->fresh('lines') ?? $credit_note);
            }
        });

        return response()->json([
            'restored' => $restocked,
            'skipped' => $skipped,
        ]);
    }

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

        $invoices = $this->supplierInvoicesForCreditNote((int) $data['pharmacy_supplier_id'])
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
    private function validatedCreditNoteHeader(Request $request): array
    {
        $header = $request->validate([
            'pharmacy_customer_id' => ['required', 'exists:pharmacy_customers,id'],
            'source_supplier_invoice_id' => ['nullable', 'exists:supplier_invoices,id'],
            'pharmacy_doctor_id' => ['nullable', 'exists:pharmacy_doctors,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'discount_type' => ['nullable', 'in:percentage,amount'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'expense' => ['nullable', 'numeric', 'min:0'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
            'expense_note' => ['nullable', 'string', 'max:255'],
        ], [
            'pharmacy_customer_id.required' => 'Customer is required for credit notes.',
        ]);

        $header['expiry_medicine'] = $request->boolean('expiry_medicine');
        $header['product_search_enabled'] = $request->boolean('product_search_enabled');
        $header['discount_type'] = $header['discount_type'] ?? 'percentage';
        $header['discount_rate'] = $header['discount_rate'] ?? 0;
        $header['discount_total'] = $header['discount_total'] ?? 0;
        $header['expense_amt'] = $header['expense_amt'] ?? ($header['expense'] ?? 0);
        $header['expense_note'] = isset($header['expense_note']) ? trim((string) $header['expense_note']) : null;
        if ($header['expense_note'] === '') {
            $header['expense_note'] = null;
        }
        // Credit notes are sales returns to customers — never bind a supplier party.
        $header['pharmacy_supplier_id'] = null;
        $header['is_b2b_invoice'] = false;
        if ($request->user()) {
            $header['billed_by'] = $request->user()->id;
        }

        return $header;
    }

    /**
     * @return Collection<int, SupplierInvoice>
     */
    private function supplierInvoicesForCreditNote(int $supplierId)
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
