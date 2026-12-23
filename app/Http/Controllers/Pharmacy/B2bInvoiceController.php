<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use App\Support\DbCompat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class B2bInvoiceController extends CustomerInvoiceController
{
    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" bill was abandoned.
        $this->discardAbandonedNewBills('b2b');

        return view('pharmacy.customer-invoices.index', [
            'title' => 'B2B Tax Invoices',
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser'])
                // Bills moved to holding stay listed (read-only) so the original
                // B2B bill is never lost after Save As Holding Invoice.
                ->where(function ($query) {
                    $query->where(fn ($b2b) => $b2b->b2bBills())
                        ->orWhere(function ($moved) {
                            $moved->where('state', 'moved_to_holding')
                                ->where('is_b2b_invoice', true)
                                ->where('is_packing_invoice', false)
                                ->where('is_quotation_invoice', false);
                        });
                })
                ->tap(fn ($query) => DbCompat::orderByInvoiceNumberDesc($query))
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'b2b-invoices.create',
            'showRoute' => 'b2b-invoices.show',
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        // Only one open "New" bill at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('b2b');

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
            'is_credit_note' => false,
            'is_debit_note' => false,
            'billed_by' => auth()->id(),
        ]);

        $redirect = redirect()->route('b2b-invoices.edit', $invoice)->with('fresh_bill', true);

        // create() always redirects to edit — reflash so pay→create→edit keeps print overlay data.
        foreach (['status', 'success', 'print_after_pay_id'] as $flashKey) {
            if (session()->has($flashKey)) {
                $redirect->with($flashKey, session($flashKey));
            }
        }

        if ($request->filled('print_paid')) {
            $redirect->with('print_after_pay_id', (int) $request->query('print_paid'));
        }

        return $redirect;
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $lines = $this->validatedLines($request);
        // array_merge so forced B2B flags win over validatedHeader()'s is_b2b_invoice.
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
        $this->markSaved($invoice);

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
        if (strtolower((string) $b2b_invoice->state) === 'cancelled') {
            return back()->withErrors(['state' => 'Cancelled invoices cannot be edited.']);
        }
        if (
            strtolower((string) ($b2b_invoice->payment_state ?? '')) === 'paid'
            || strtolower((string) $b2b_invoice->state) === 'paid'
        ) {
            return back()->withErrors(['state' => 'Paid invoices are read-only.']);
        }
        if (strtolower((string) $b2b_invoice->state) === 'moved_to_holding') {
            return back()->withErrors(['state' => 'Invoices moved to holding are read-only.']);
        }

        $lines = $this->validatedLines($request);
        $b2b_invoice->loadMissing('lines');
        $previousAllocations = $this->service->stockAllocationSnapshot($b2b_invoice);
        $previousCustomerId = $b2b_invoice->pharmacy_customer_id
            ? (int) $b2b_invoice->pharmacy_customer_id
            : null;

        // array_merge (not +): PHP + keeps left-side keys, which cleared is_b2b_invoice on pay/save.
        $b2b_invoice->update(array_merge($this->validatedHeader($request), [
            'is_b2b_invoice' => true,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]));
        $b2b_invoice->lines()->delete();
        $b2b_invoice->unsetRelation('lines');
        $this->syncLines($b2b_invoice, $lines);

        try {
            $this->service->recalculate($b2b_invoice->fresh('lines'));
            $this->service->syncCustomerCreditFromInvoice(
                $b2b_invoice->fresh() ?? $b2b_invoice,
                $previousCustomerId
            );
            $this->service->assertCreditLimit($b2b_invoice->fresh());
            $this->service->resyncStockAllocations($b2b_invoice->fresh('lines'), $previousAllocations);
        } catch (ValidationException $e) {
            $this->service->syncCustomerCreditFromInvoice(
                $b2b_invoice->fresh() ?? $b2b_invoice,
                $previousCustomerId
            );

            return back()->withInput()->withErrors($e->errors());
        } catch (\InvalidArgumentException $e) {
            $this->service->syncCustomerCreditFromInvoice(
                $b2b_invoice->fresh() ?? $b2b_invoice,
                $previousCustomerId
            );

            return back()->withInput()->withErrors(['credit' => $e->getMessage()]);
        }

        $this->markSaved($b2b_invoice);

        // Credit bills: staff password marks the saved bill paid.
        if ($request->boolean('credit_pay_after_save')) {
            return $this->registerCreditPayment($request, $b2b_invoice->fresh('lines') ?? $b2b_invoice);
        }

        $this->rememberWorkTimerState($request, (int) $b2b_invoice->id);

        // Same F12 / Pay flow as cash/credit: save lines, then pay + print.
        if ($request->boolean('pay_after_save')) {
            $fresh = $b2b_invoice->fresh('lines') ?? $b2b_invoice;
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

        if ($holdRedirect = $this->holdAfterSaveIfRequested($request, $b2b_invoice)) {
            return $holdRedirect;
        }

        // Prev/Next "Save changes": continue to the chosen invoice after save.
        $navAfterSave = $this->safeInternalRedirect($request->input('nav_after_save'));
        if ($navAfterSave) {
            return redirect($navAfterSave)->with('status', 'Invoice saved.');
        }

        $redirect = redirect()->route('b2b-invoices.edit', $b2b_invoice)->with('status', 'Invoice saved.');

        if ($request->boolean('open_hold')) {
            return $redirect->with('open_hold', true);
        }

        if ($request->boolean('open_pay')) {
            return $redirect->with('open_pay', true);
        }

        if ($request->boolean('open_print')) {
            return $redirect->with('open_print', true);
        }

        return $redirect;
    }

    /**
     * Rebill: reopen a paid B2B invoice as a draft so its items can be edited.
     */
    public function rebill(CustomerInvoice $b2b_invoice): RedirectResponse
    {
        return $this->rebillInvoice($b2b_invoice);
    }
}
