<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DebitNoteController extends CustomerInvoiceController
{
    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'Debit Note',
            'invoices' => CustomerInvoice::with(['customer', 'sourceCustomerInvoice', 'billedByUser'])
                ->where('is_debit_note', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'debit-notes.create',
            'showRoute' => 'debit-notes.show',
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

        return redirect()->route('debit-notes.edit', $invoice);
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
        $recalculated = $this->service->recalculate($invoice);
        $recalculated->update([
            'invoice_amount' => (float) $recalculated->total,
        ]);

        return redirect()->route('debit-notes.edit', $invoice)->with('status', 'Debit note created.');
    }

    public function show(CustomerInvoice $debit_note): View
    {
        $debit_note->load([
            'customer',
            'sourceCustomerInvoice',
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

        if ($debit_note->state === 'posted') {
            return redirect()->route('debit-notes.show', $debit_note);
        }

        $debit_note->load(['lines', 'customer', 'sourceCustomerInvoice']);

        return $this->form($debit_note)->with([
            'routePrefix' => 'debit-notes',
            'sourceCustomerInvoices' => $this->customerInvoicesForDebitNote(
                (int) (old('pharmacy_customer_id', $debit_note->pharmacy_customer_id) ?: 0),
                (int) $debit_note->id
            ),
        ]);
    }

    public function update(Request $request, CustomerInvoice $debit_note): RedirectResponse
    {
        if ($debit_note->state === 'posted' || $debit_note->state === 'cancelled') {
            return back()->withErrors(['state' => 'This debit note cannot be edited.']);
        }

        $lines = $this->validatedLines($request);
        $debit_note->update($this->validatedDebitNoteHeader($request) + [
            'is_debit_note' => true,
            'is_credit_note' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $debit_note->lines()->delete();
        $debit_note->unsetRelation('lines');
        $this->syncLines($debit_note, $lines);
        $recalculated = $this->service->recalculate($debit_note->fresh('lines'));
        $recalculated->update([
            'invoice_amount' => (float) $recalculated->total,
        ]);

        $redirect = redirect()->route('debit-notes.edit', $debit_note)->with('status', 'Debit note saved.');

        if ($request->boolean('open_hold')) {
            return $redirect->with('open_hold', true);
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
        $debit_note->update([
            'state' => 'posted',
            'status' => 'posted',
            'balance' => (float) $debit_note->fresh()->total,
        ]);

        return redirect()->route('debit-notes.index')
            ->with('status', 'Debit note posted.');
    }

    /**
     * Return lines from a customer invoice for debit-note product returns.
     */
    public function customerInvoiceLines(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_invoice_id' => ['required', 'exists:customer_invoices,id'],
        ]);

        $invoice = CustomerInvoice::query()
            ->salesBills()
            ->with(['customer', 'lines.medicine', 'lines.potency', 'lines.company', 'lines.packing', 'lines.group', 'lines.rack'])
            ->findOrFail((int) $data['customer_invoice_id']);

        $lines = $invoice->lines
            ->filter(fn (CustomerInvoiceLine $line) => $line->medicine_id)
            ->map(function (CustomerInvoiceLine $line) {
                return [
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'batch' => $line->batch,
                    'mfg' => $line->mfg,
                    'exp' => optional($line->exp)->toDateString(),
                    'qty' => (float) ($line->qty ?? 0),
                    'mrp' => (float) ($line->mrp ?? 0),
                    'discount_percent' => (float) ($line->discount_percent ?? 0),
                    'tax_percent' => (float) ($line->tax_percent ?? 5),
                    'unit_p' => (float) ($line->unit_p ?? $line->mrp ?? 0),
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
                'pharmacy_customer_id' => $invoice->pharmacy_customer_id,
                'customer_name' => $invoice->customer?->name,
                'phone_no' => $invoice->phone_no ?: $invoice->customer?->phone,
                'address' => $invoice->address,
            ],
            'lines' => $lines,
        ]);
    }

    public function customerInvoiceOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_customer_id' => ['required', 'exists:pharmacy_customers,id'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        $invoices = $this->customerInvoicesForDebitNote(
            (int) $data['pharmacy_customer_id'],
            (int) ($data['exclude_id'] ?? 0)
        )
            ->map(fn (CustomerInvoice $invoice) => [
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
            'pharmacy_customer_id' => ['required', 'exists:pharmacy_customers,id'],
            'source_customer_invoice_id' => ['nullable', 'exists:customer_invoices,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'discount_type' => ['nullable', 'in:percentage,amount'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0'],
            'previous_invoice' => ['nullable', 'string', 'max:100'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'expense' => ['nullable', 'numeric', 'min:0'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
            'expense_note' => ['nullable', 'string', 'max:255'],
        ], [
            'pharmacy_customer_id.required' => 'Supplier is required for debit notes.',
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
        $header['invoice_amount'] = $header['invoice_amount'] ?? 0;
        $header['pharmacy_supplier_id'] = null;
        $header['source_supplier_invoice_id'] = null;
        if ($request->user()) {
            $header['billed_by'] = $request->user()->id;
        }

        $customerId = (int) $header['pharmacy_customer_id'];
        $header['is_b2b_invoice'] = (bool) PharmacyCustomer::query()->whereKey($customerId)->value('is_b2b');

        if (! empty($header['source_customer_invoice_id'])) {
            $source = CustomerInvoice::query()->find((int) $header['source_customer_invoice_id']);
            if (! $source || $source->is_debit_note || $source->is_credit_note) {
                throw ValidationException::withMessages([
                    'source_customer_invoice_id' => 'Select a valid previous invoice.',
                ]);
            }
            if ((int) $source->pharmacy_customer_id !== $customerId) {
                throw ValidationException::withMessages([
                    'source_customer_invoice_id' => 'Selected previous invoice does not belong to this supplier.',
                ]);
            }
            $header['previous_invoice'] = ! empty($header['previous_invoice'])
                ? $header['previous_invoice']
                : $source->displayNumber();
        }

        return $header;
    }

    /**
     * @return Collection<int, CustomerInvoice>
     */
    private function customerInvoicesForDebitNote(int $customerId, int $excludeId = 0)
    {
        if ($customerId <= 0) {
            return collect();
        }

        return CustomerInvoice::query()
            ->salesBills()
            ->where('pharmacy_customer_id', $customerId)
            ->where('state', '!=', 'cancelled')
            ->whereHas('lines')
            ->when($excludeId > 0, fn ($query) => $query->where('id', '!=', $excludeId))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }
}
