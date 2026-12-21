<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuotationController extends CustomerInvoiceController
{
    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" quotation was abandoned.
        $this->discardAbandonedNewBills('quotation');

        return view('pharmacy.customer-invoices.index', [
            'title' => 'Quotations',
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser'])
                ->where('is_quotation_invoice', true)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'quotations.create',
            'showRoute' => 'quotations.show',
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        // Only one open "New" quotation at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('quotation');

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
            'is_b2b_invoice' => false,
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'billed_by' => auth()->id(),
        ]);

        return redirect()->route('quotations.edit', $invoice)->with('fresh_bill', true);
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $lines = $this->validatedLines($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->markSaved($invoice);

        return redirect()->route('quotations.edit', $invoice)->with('status', 'Quotation created.');
    }

    public function show(CustomerInvoice $quotation): View
    {
        $quotation->load(['customer', 'lines.medicine', 'responsiblePerson', 'doctor']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $quotation,
            'routePrefix' => 'quotations',
        ]);
    }

    public function edit(CustomerInvoice $quotation): View|RedirectResponse
    {
        if (! $quotation->is_quotation_invoice) {
            return redirect()->route('customer-invoices.edit', $quotation);
        }

        $quotation->load('lines');

        return $this->form($quotation)->with('routePrefix', 'quotations');
    }

    public function update(Request $request, CustomerInvoice $quotation): RedirectResponse
    {
        if ($quotation->state === 'cancelled') {
            return back()->withErrors(['state' => 'This quotation cannot be edited.']);
        }

        $lines = $this->validatedLines($request);
        $quotation->update($this->validatedHeader($request) + [
            'is_quotation_invoice' => true,
            'quotation_is_open' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
        ]);
        $quotation->lines()->delete();
        $quotation->unsetRelation('lines');
        $this->syncLines($quotation, $lines);
        $this->service->recalculate($quotation->fresh('lines'));
        $this->markSaved($quotation);

        return redirect()->route('quotations.edit', $quotation)->with('status', 'Quotation saved.');
    }

    /**
     * Import quotation lines into a new cash/credit customer invoice.
     */
    public function importToInvoice(Request $request, CustomerInvoice $quotation): RedirectResponse
    {
        if (! $quotation->is_quotation_invoice) {
            return back()->withErrors(['state' => 'Not a quotation.']);
        }

        if ($quotation->state === 'cancelled') {
            return back()->withErrors(['state' => 'Cancelled quotations cannot be imported.']);
        }

        // Persist current form values first so import uses the latest lines.
        if ($request->has('gst_type') || $request->has('lines')) {
            $lines = $this->validatedLines($request);
            $quotation->update($this->validatedHeader($request) + [
                'is_quotation_invoice' => true,
                'quotation_is_open' => true,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ]);
            $quotation->lines()->delete();
            $quotation->unsetRelation('lines');
            $this->syncLines($quotation, $lines);
            $this->service->recalculate($quotation->fresh('lines'));
        }

        $quotation->load('lines');

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $quotation->pharmacy_customer_id,
            'phone_no' => $quotation->phone_no,
            'address' => $quotation->address,
            'gst_type' => $quotation->gst_type ?: 'minus',
            'payment_mode' => $quotation->payment_mode ?: 'cash',
            'responsible_person_id' => $quotation->responsible_person_id,
            'pharmacy_doctor_id' => $quotation->pharmacy_doctor_id,
            'discount_category_id' => $quotation->discount_category_id,
            'discount_type' => $quotation->discount_type ?: 'percentage',
            'discount_rate' => $quotation->discount_rate ?: 0,
            'discount_total' => $quotation->discount_total ?: 0,
            'expense' => $quotation->expense ?: 0,
            'expense_amt' => $quotation->expense_amt ?: 0,
            'expiry_medicine' => (bool) $quotation->expiry_medicine,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'status' => 'draft',
            'is_quotation_invoice' => false,
            'quotation_is_open' => false,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_credit_note' => false,
            'is_debit_note' => false,
            'is_b2b_invoice' => (bool) $quotation->is_b2b_invoice,
            'billed_by' => auth()->id(),
        ]);

        $lines = $quotation->lines->map(fn ($line) => [
            'medicine_id' => $line->medicine_id,
            'potency_id' => $line->potency_id,
            'company_id' => $line->company_id,
            'packing_id' => $line->packing_id,
            'group_id' => $line->group_id,
            'rack_id' => $line->rack_id,
            'entry_stock_id' => $line->entry_stock_id,
            'stock_allocated' => true,
            'batch' => $line->batch,
            'mfg' => $line->mfg,
            'exp' => optional($line->exp)->toDateString(),
            'qty' => $line->qty,
            'mrp' => $line->mrp,
            'discount_percent' => $line->discount_percent,
            'tax_percent' => $line->tax_percent,
            'unit_p' => $line->unit_p,
            'hsn' => $line->hsn,
        ])->all();

        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice->fresh('lines'));

        $quotation->update([
            'state' => 'open',
            'status' => 'open',
            'quotation_is_open' => true,
        ]);

        return redirect()->route('customer-invoices.edit', $invoice)
            ->with('status', 'Quotation imported to invoice '.$invoice->displayNumber().'.');
    }
}
