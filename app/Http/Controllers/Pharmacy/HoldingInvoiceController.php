<?php

namespace App\Http\Controllers\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HoldingInvoiceController extends CustomerInvoiceController
{
    public function options(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $limit = (int) ($filters['limit'] ?? 8);

        $query = CustomerInvoice::query()
            ->with('customer:id,name')
            ->holdingBills()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $matching) use ($like): void {
                    $matching->where('invoice_number', 'like', $like)
                        ->orWhere('sequence_name', 'like', $like)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', $like));
                });
            })
            ->orderByDesc('id');

        $records = $query
            ->limit($limit + 1)
            ->get(['id', 'invoice_number', 'sequence_name', 'invoice_date', 'pharmacy_customer_id']);

        return response()->json([
            'items' => $records->take($limit)->map(function (CustomerInvoice $invoice): array {
                $number = $invoice->displayNumber();
                $customer = $invoice->customer?->name ?: 'Walk-in';
                $date = optional($invoice->invoice_date)->format('d/m/Y') ?: '—';

                return [
                    'id' => $invoice->id,
                    'number' => $number,
                    'label' => $number.' - '.$customer.' - '.$date,
                ];
            })->values(),
            'has_more' => $records->count() > $limit,
        ]);
    }

    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" bill was abandoned.
        $this->discardAbandonedNewBills('holding');

        return view('pharmacy.customer-invoices.index', [
            'title' => 'Holding Invoice',
            'invoices' => CustomerInvoice::with(['customer', 'billedByUser', 'movedToCustomerInvoice'])
                ->holdingBills()
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'holding-invoices.create',
            'showRoute' => 'holding-invoices.show',
        ]);
    }

    /**
     * New holding bill is persisted straight away (like a customer invoice) so it
     * gets its NNNN/YYYY-YY number and the Prev/Next save-or-discard prompt works.
     */
    public function create(Request $request): RedirectResponse
    {
        // Only one open "New" bill at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills('holding');

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'billed_by' => $request->user()?->id,
        ]);

        // Keep post-confirm flash (print the just-held bill) across this redirect.
        $redirect = redirect()->route('holding-invoices.edit', $invoice)->with('fresh_bill', true);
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
            'is_holding_invoice' => true,
            'holding_is_open' => true,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->syncLines($invoice, $lines);
        $this->service->recalculate($invoice);
        $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);
        $this->service->allocateStockForInvoice($invoice->fresh('lines'));
        $this->markSaved($invoice);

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
        $state = strtolower((string) $customerInvoice->state);

        // Import to Invoice: posted/open/holding bills have no editable lines, so run
        // the import straight away using the already-saved holding lines.
        if ($request->boolean('import_after_save') && in_array($state, ['moved_to_holding', 'open', 'holding', 'posted'], true)) {
            return $this->importToInvoice($request, $customerInvoice);
        }

        // Locked holding bills stay line-readonly, but expense must still save for print.
        if (in_array($state, ['moved_to_holding', 'open', 'holding', 'posted'], true)) {
            return $this->updateHoldingExpenseForPrint($request, $customerInvoice);
        }

        if ($state === 'moved') {
            return back()->withErrors(['state' => 'Imported holding bills are read-only.']);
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
        $this->markSaved($customerInvoice);

        // Import to Invoice wizard: persist current form lines first, then copy onto a customer invoice.
        if ($request->boolean('import_after_save')) {
            return $this->importToInvoice($request, $customerInvoice->fresh('lines') ?? $customerInvoice);
        }

        // F12 Save & Print: the wizard submits the invoice form with the staff password.
        if ($request->boolean('confirm_holding_after_save')) {
            $password = (string) $request->input('password', '');
            if (! $request->user() || ! $request->user()->verifyStaffPassword($password)) {
                return back()
                    ->withInput($request->except('password'))
                    ->withErrors(['password' => 'Invalid Staff Password.'])
                    ->with('open_holding_f12', true);
            }

            return redirect()->route('holding-invoices.create')
                ->with('status', 'Holding invoice confirmed.')
                ->with('print_after_pay_id', $customerInvoice->id);
        }

        $navAfterSave = $this->safeInternalRedirect($request->input('nav_after_save'));
        if ($navAfterSave) {
            return redirect($navAfterSave)->with('status', 'Invoice saved.');
        }

        $redirect = redirect()->route('holding-invoices.edit', $customerInvoice)->with('status', 'Invoice saved.');

        // F12: save then open staff-password confirmation (no Pay on holding).
        if ($request->boolean('open_holding_f12')) {
            return $redirect->with('open_holding_f12', true);
        }

        if ($request->boolean('open_print')) {
            return $redirect->with('open_print', true);
        }

        return $redirect;
    }

    /**
     * Persist expense on an otherwise read-only holding bill so F10 print includes it.
     */
    protected function updateHoldingExpenseForPrint(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate([
            'expense_note' => ['nullable', 'string', 'max:255'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
        ]);

        $expenseAmt = round((float) ($data['expense_amt'] ?? 0), 2);
        $expenseNote = isset($data['expense_note']) ? trim((string) $data['expense_note']) : null;
        if ($expenseNote === '') {
            $expenseNote = null;
        }
        if (
            $expenseAmt <= 0.00001
            && $expenseNote !== null
            && preg_match('/^\d+(?:\.\d{1,2})?$/', $expenseNote) === 1
        ) {
            $expenseAmt = round((float) $expenseNote, 2);
            $expenseNote = null;
        }

        $customerInvoice->update([
            'expense_amt' => $expenseAmt,
            'expense' => $expenseAmt,
            'expense_note' => $expenseNote,
        ]);
        $this->service->recalculate($customerInvoice->fresh('lines'));

        $redirect = redirect()
            ->route('holding-invoices.edit', $customerInvoice)
            ->with('status', 'Expense saved.');

        if ($request->boolean('open_print')) {
            return $redirect->with('open_print', true);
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

        // Password confirmed: print this holding bill, then start a new holding invoice.
        return redirect()->route('holding-invoices.create')
            ->with('status', 'Holding invoice confirmed.')
            ->with('print_after_pay_id', $holding_invoice->id);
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
