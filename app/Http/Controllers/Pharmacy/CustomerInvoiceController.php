<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Services\Pharmacy\CashCreditTimerLogService;
use App\Services\Pharmacy\CustomerGroupDiscountResolver;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Services\Pharmacy\GroupWiseLinkResolver;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Auditing\AuditLogger;
use App\Support\DbCompat;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerInvoiceController extends Controller
{
    public function __construct(
        protected readonly CustomerInvoiceService $service,
        protected readonly CashCreditTimerLogService $timerLogService,
        protected readonly WkhtmlToPdf $wkhtmlToPdf,
        protected readonly GroupWiseLinkResolver $groupWiseLinks,
        protected readonly CustomerGroupDiscountResolver $customerGroupDiscounts,
    ) {}

    public function index(): View
    {
        // Coming back to the list (browser Back / menu) means the "New" bill was abandoned.
        $this->discardAbandonedNewBills();

        $search = trim((string) request()->string('q'));
        // Dashboard Payment History includes B2B tax invoices with cash/credit bills.
        $includeB2b = request()->boolean('include_b2b');
        $statusFilter = strtolower(trim((string) request()->string('status')));

        $query = CustomerInvoice::with(['customer', 'billedByUser', 'movedToCustomerInvoice'])
            // Include bills moved to holding so the tree can show held status.
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->where(function ($query) {
                $query->where('is_holding_invoice', false)
                    ->orWhere('state', 'moved_to_holding');
            });

        if (! $includeB2b) {
            $query->where('is_b2b_invoice', false)
                ->where(function ($inner) {
                    $inner->whereNull('pharmacy_customer_id')
                        ->orWhereHas('customer', fn ($customer) => $customer->where('is_b2b', false));
                });
        }

        // Status pills filter by the same buckets shown in the list.
        $paidCondition = "(COALESCE(payment_state, '') = 'paid' OR (state IN ('posted', 'paid') AND ABS(COALESCE(balance, 0)) <= 0.009))";

        $invoices = $query
            ->when(in_array($statusFilter, ['unpaid', 'paid', 'credit_unpaid', 'credit_paid', 'cancelled'], true), function ($query) use ($statusFilter, $paidCondition) {
                match ($statusFilter) {
                    'cancelled' => $query->where('state', 'cancelled'),
                    'paid' => $query->where('state', '!=', 'cancelled')
                        ->where(function ($inner) {
                            $inner->where('payment_mode', '!=', 'credit')->orWhereNull('payment_mode');
                        })
                        ->whereIn('state', ['posted', 'paid'])
                        ->whereRaw($paidCondition),
                    'unpaid' => $query->where('state', '!=', 'cancelled')
                        ->where('state', '!=', 'moved_to_holding')
                        ->where(function ($inner) use ($paidCondition) {
                            $inner->where(function ($nonCredit) use ($paidCondition) {
                                $nonCredit->where(function ($mode) {
                                    $mode->where('payment_mode', '!=', 'credit')->orWhereNull('payment_mode');
                                })->whereRaw('NOT '.$paidCondition);
                            })->orWhere(function ($creditDraft) {
                                $creditDraft->where('payment_mode', 'credit')->where('state', 'draft');
                            });
                        }),
                    'credit_paid' => $query->where('payment_mode', 'credit')
                        ->whereIn('state', ['posted', 'paid'])
                        ->whereRaw($paidCondition),
                    'credit_unpaid' => $query->where('payment_mode', 'credit')
                        ->whereNotIn('state', ['draft', 'cancelled'])
                        ->whereRaw('NOT '.$paidCondition),
                };
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('invoice_number', 'like', $like)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like));
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.customer-invoices.index', [
            'title' => $includeB2b ? 'Payment History' : 'Customer Invoices',
            'invoices' => $invoices,
            'createRoute' => 'customer-invoices.create',
            'showRoute' => 'customer-invoices.show',
            'showSearch' => true,
            'showBackToHome' => true,
            'searchTerm' => $search,
            'includeB2b' => $includeB2b,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        // Only one open "New" bill at a time: drop the previous untouched shell.
        $this->discardAbandonedNewBills();

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'billed_by' => auth()->id(),
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $redirect = redirect()->route('customer-invoices.edit', $invoice)->with('fresh_bill', true);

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
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->syncLines($invoice, $lines);

        try {
            $this->service->recalculate($invoice);
            $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);
            $this->service->assertCreditLimit($invoice->fresh());
            $this->service->allocateStockForInvoice($invoice->fresh('lines'));
        } catch (ValidationException $e) {
            $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);

            return redirect()->route('customer-invoices.edit', $invoice)
                ->withErrors($e->errors());
        } catch (\InvalidArgumentException $e) {
            $this->service->syncCustomerCreditFromInvoice($invoice->fresh() ?? $invoice);

            return redirect()->route('customer-invoices.edit', $invoice)
                ->withErrors(['credit' => $e->getMessage()]);
        }

        $this->markSaved($invoice);
        $this->rememberWorkTimerState($request, (int) $invoice->id);

        return redirect()->route('customer-invoices.edit', $invoice)->with('status', 'Invoice saved.');
    }

    public function show(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'doctor', 'lines.medicine', 'responsiblePerson']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $customerInvoice,
            'routePrefix' => 'customer-invoices',
        ]);
    }

    public function edit(CustomerInvoice $customerInvoice): View|RedirectResponse
    {
        // Cancelled bills open in the normal invoice form (read-only, with the Cancelled pill).
        $customerInvoice->load('lines');

        // Backup for pay→edit?print_paid=… when flash was dropped by an intermediate hop.
        if (request()->filled('print_paid') && ! session()->has('print_after_pay_id')) {
            session()->flash('print_after_pay_id', (int) request()->query('print_paid'));
        }

        return $this->form($customerInvoice);
    }

    public function update(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        if (strtolower((string) $customerInvoice->state) === 'cancelled') {
            return back()->withErrors(['state' => 'Cancelled invoices cannot be edited.']);
        }
        if (
            strtolower((string) ($customerInvoice->payment_state ?? '')) === 'paid'
            || strtolower((string) $customerInvoice->state) === 'paid'
        ) {
            return back()->withErrors(['state' => 'Paid invoices are read-only.']);
        }
        if (strtolower((string) $customerInvoice->state) === 'moved_to_holding') {
            return back()->withErrors(['state' => 'Invoices moved to holding are read-only.']);
        }
        $lines = $this->validatedLines($request);
        $customerInvoice->loadMissing('lines');
        if ($customerInvoice->lines->isNotEmpty() && $lines === []) {
            return redirect()
                ->route($this->editRouteFor($customerInvoice), $customerInvoice)
                ->withErrors(['lines' => 'This save did not include any invoice items. The existing items were kept.']);
        }

        $header = $this->validatedHeader($request);
        $previousAllocations = $this->service->stockAllocationSnapshot($customerInvoice);
        $previousCustomerId = $customerInvoice->pharmacy_customer_id
            ? (int) $customerInvoice->pharmacy_customer_id
            : null;

        try {
            DB::transaction(function () use (
                $customerInvoice,
                $header,
                $lines,
                $previousAllocations,
                $previousCustomerId
            ): void {
                $customerInvoice->update($header);
                $customerInvoice->lines()->delete();
                $customerInvoice->unsetRelation('lines');
                $this->syncLines($customerInvoice, $lines);

                $this->service->recalculate($customerInvoice->fresh('lines'));
                $this->service->syncCustomerCreditFromInvoice(
                    $customerInvoice->fresh() ?? $customerInvoice,
                    $previousCustomerId
                );
                $this->service->assertCreditLimit($customerInvoice->fresh());
                // Replacing invoice lines and stock allocations is one atomic edit.
                $this->service->resyncStockAllocations($customerInvoice->fresh('lines'), $previousAllocations);
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['credit' => $e->getMessage()]);
        }

        $this->markSaved($customerInvoice);

        // Credit bills: staff password opens the saved bill and starts the next invoice.
        if ($request->boolean('credit_pay_after_save')) {
            return $this->registerCreditPayment($request, $customerInvoice->fresh('lines') ?? $customerInvoice);
        }

        $this->rememberWorkTimerState($request, (int) $customerInvoice->id);

        // F12 / Pay password submit: save lines first, then register payment and open print.
        if ($request->boolean('pay_after_save')) {
            $fresh = $customerInvoice->fresh('lines') ?? $customerInvoice;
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

        // Save As Holding Invoice: save lines first, then park on holding with staff password.
        if ($holdRedirect = $this->holdAfterSaveIfRequested($request, $customerInvoice)) {
            return $holdRedirect;
        }

        // Prev/Next "Save this record": continue to the chosen invoice after save.
        $navAfterSave = $this->safeInternalRedirect($request->input('nav_after_save'));
        if ($navAfterSave) {
            return redirect($navAfterSave)->with('status', 'Invoice saved.');
        }

        $redirect = redirect()
            ->route($this->editRouteFor($customerInvoice->fresh() ?? $customerInvoice), $customerInvoice)
            ->with('status', 'Invoice saved.');

        // Legacy: save then open Hold wizard (new UI opens wizard first via hold_after_save).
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

    public function verify(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate([
            'staff_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $timing = $this->timerLogService->timingFromRequest($request->all());

        try {
            $this->service->verifyAndPostAsStaff(
                $customerInvoice->fresh('lines'),
                (string) ($data['staff_name'] ?? ''),
                $data['password'],
                $timing
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $returnPrefix = strtolower((string) $request->input('return_prefix', ''));
        $allowedPrefixes = ['customer-invoices', 'b2b-invoices', 'holding-invoices', 'packing-slips', 'credit-notes', 'debit-notes', 'quotations'];
        $returnUrl = in_array($returnPrefix, $allowedPrefixes, true) && Route::has($returnPrefix.'.edit')
            ? route($returnPrefix.'.edit', $customerInvoice)
            : route('customer-invoices.edit', $customerInvoice);

        return redirect($returnUrl)
            ->with('status', 'Invoice verified.');
    }

    public function hold(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        try {
            $held = $this->service->saveAsHolding(
                $customerInvoice->fresh('lines'),
                $request->user(),
                $data['password']
            );
        } catch (ValidationException $e) {
            // Re-open the hold password wizard so the failure is obvious.
            return back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('open_hold', true);
        }

        return redirect()->route('holding-invoices.index')
            ->with('status', 'Bill moved to holding invoice as '.$held->displayNumber().'.');
    }

    /**
     * After a normal invoice save, park the bill on Holding when the hold wizard submitted.
     */
    protected function holdAfterSaveIfRequested(Request $request, CustomerInvoice $invoice): ?RedirectResponse
    {
        if (! $request->boolean('hold_after_save')) {
            return null;
        }

        $password = trim((string) $request->input('password', $request->input('staff_password', '')));
        if ($password === '') {
            return back()
                ->withInput()
                ->withErrors(['password' => 'Staff password is required.'])
                ->with('open_hold', true);
        }

        try {
            $held = $this->service->saveAsHolding(
                $invoice->fresh('lines') ?? $invoice,
                $request->user(),
                $password
            );
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('open_hold', true);
        }

        return redirect()->route('holding-invoices.index')
            ->with('status', 'Bill moved to holding invoice as '.$held->displayNumber().'.');
    }

    public function cancel(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $wasHolding = (bool) $customerInvoice->is_holding_invoice;
        $wasPacking = (bool) $customerInvoice->is_packing_invoice;
        $wasCreditNote = (bool) $customerInvoice->is_credit_note;
        $wasDebitNote = (bool) $customerInvoice->is_debit_note;
        $wasQuotation = (bool) $customerInvoice->is_quotation_invoice;
        $wasB2b = (bool) $customerInvoice->is_b2b_invoice;

        try {
            $this->service->cancel(
                $customerInvoice->fresh('lines'),
                $request->user(),
                $data['password']
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $indexRoute = match (true) {
            $wasHolding => 'holding-invoices.index',
            $wasPacking => 'packing-slips.index',
            $wasCreditNote => 'credit-notes.index',
            $wasDebitNote => 'debit-notes.index',
            $wasQuotation => 'quotations.index',
            $wasB2b => 'b2b-invoices.index',
            default => 'customer-invoices.index',
        };

        return redirect()->route($indexRoute)
            ->with('status', 'Invoice cancelled; stock adjusted.');
    }

    /**
     * Rebill: reopen a paid invoice as a draft so its existing items can be edited.
     */
    public function rebill(CustomerInvoice $customerInvoice): RedirectResponse
    {
        return $this->rebillInvoice($customerInvoice);
    }

    protected function rebillInvoice(CustomerInvoice $invoice): RedirectResponse
    {
        try {
            $invoice = $this->service->rebill($invoice);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route($this->editRouteFor($invoice), $invoice)
            ->with('status', 'Invoice reopened as draft. Edit the items and pay again when ready.');
    }

    /**
     * Return the qty of deleted invoice lines to stock.
     *
     * Delete Line drops rows on screen without saving the form, so each deleted
     * line id is posted here in the background. Only lines that still exist are
     * restored: a line removed by an earlier call (or by a save) is skipped, so a
     * batch can never be restocked twice for the same line.
     */
    public function restockLines(Request $request, CustomerInvoice $customerInvoice): JsonResponse
    {
        $state = strtolower((string) $customerInvoice->state);
        $paymentState = strtolower((string) ($customerInvoice->payment_state ?? ''));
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

        DB::transaction(function () use ($customerInvoice, $lineIds, &$restocked, &$skipped): void {
            foreach ($lineIds as $lineId) {
                $line = $customerInvoice->lines()->lockForUpdate()->find($lineId);
                if (! $line) {
                    // Already restocked, or removed by a save: never restore twice.
                    $skipped[] = $lineId;

                    continue;
                }

                if ($line->entry_stock_id && (float) $line->qty > 0) {
                    $this->service->releaseStockAllocations([
                        (int) $line->entry_stock_id => (float) $line->qty,
                    ], $customerInvoice->displayNumber());
                }

                $line->delete();
                $restocked += 1;
            }

            if ($restocked > 0) {
                $this->service->recalculate($customerInvoice->fresh('lines') ?? $customerInvoice);
            }
        });

        return response()->json([
            'restored' => $restocked,
            'skipped' => $skipped,
        ]);
    }

    /**
     * Leave-page discard for the current invoice.
     * "Discard this record" throws the draft away, including any products added
     * to it, so the next New invoice reuses the same number.
     * Posted / paid / moved / cancelled bills are never deleted here.
     */
    public function discard(Request $request, CustomerInvoice $customerInvoice): JsonResponse|RedirectResponse
    {
        $redirectTo = $this->safeInternalRedirect($request->input('redirect_to'));
        $fallback = $this->indexRouteForInvoice($customerInvoice);

        $deleted = false;
        $restored = false;
        $customerId = $customerInvoice->pharmacy_customer_id
            ? (int) $customerInvoice->pharmacy_customer_id
            : null;
        $hasRebillSnapshot = is_array($customerInvoice->rebill_snapshot)
            && ! empty($customerInvoice->rebill_snapshot);
        if ($hasRebillSnapshot) {
            // Rebill turns a paid bill into a draft of the same row: discard must put the
            // paid bill back, not throw it away.
            $restored = $this->service->restoreRebilledDraft($customerInvoice);
        }
        if (! $restored && $this->isDiscardableDraft($customerInvoice)) {
            $deleted = DB::transaction(function () use ($customerInvoice): bool {
                // Give reserved qty back before the draft row disappears.
                $snapshot = $this->service->stockAllocationSnapshot($customerInvoice->loadMissing('lines'));
                if ($customerInvoice->is_credit_note) {
                    foreach (array_keys($snapshot) as $stockId) {
                        $stock = EntryStock::query()->lockForUpdate()->find((int) $stockId);
                        if (! $stock) {
                            continue;
                        }
                        $before = (float) $stock->stock;
                        $stock->delete();
                        AuditLogger::stock($stock, 'stock_delete', $before, 0.0, 'Credit note discarded: return batch removed', $customerInvoice->displayNumber());
                    }
                } else {
                    $this->service->releaseStockAllocations($snapshot, $customerInvoice->displayNumber());
                }
                $customerInvoice->lines()->delete();

                return (bool) $customerInvoice->delete();
            });
        }

        if ($deleted && $customerId) {
            PharmacyCustomer::query()->find($customerId)?->syncCreditCountersFromInvoices();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => $deleted,
                'restored' => $restored,
                'redirect' => $redirectTo,
            ]);
        }

        return redirect($redirectTo ?: route($fallback))
            ->with('status', match (true) {
                $restored => 'Rebill discarded. Bill restored to its previous paid state.',
                $deleted => 'Draft discarded.',
                default => 'Changes discarded.',
            });
    }

    /**
     * Delete "New" bills of a module that were opened but never saved.
     *
     * create() writes a draft row so the form has an id (Pay, Verify, Hold, Print,
     * Discard and F12 all need one), but a bill the operator left with Back must not
     * stay on record. An abandoned shell is an unsaved draft with no lines, so
     * removing it loses nothing and frees the number for the next bill.
     */
    protected function discardAbandonedNewBills(string $module = 'customer'): void
    {
        $userId = auth()->id();

        $flags = match ($module) {
            'b2b' => [
                'is_b2b_invoice' => true,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_quotation_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ],
            'holding' => [
                'is_holding_invoice' => true,
                'is_b2b_invoice' => false,
                'is_packing_invoice' => false,
                'is_quotation_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ],
            'packing' => [
                'is_packing_invoice' => true,
                'is_b2b_invoice' => false,
                'is_holding_invoice' => false,
                'is_quotation_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ],
            'quotation' => [
                'is_quotation_invoice' => true,
                'is_b2b_invoice' => false,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ],
            'credit-note' => [
                'is_credit_note' => true,
                'is_b2b_invoice' => false,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_quotation_invoice' => false,
                'is_debit_note' => false,
            ],
            'debit-note' => [
                'is_debit_note' => true,
                'is_b2b_invoice' => false,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_quotation_invoice' => false,
                'is_credit_note' => false,
            ],
            default => [
                'is_b2b_invoice' => false,
                'is_holding_invoice' => false,
                'is_packing_invoice' => false,
                'is_quotation_invoice' => false,
                'is_credit_note' => false,
                'is_debit_note' => false,
            ],
        };

        $abandoned = CustomerInvoice::query()
            ->whereNull('saved_at')
            ->where('state', 'draft')
            ->where('status', 'draft')
            ->where($flags)
            ->whereDoesntHave('lines')
            ->when($userId, fn ($query) => $query->where('billed_by', $userId))
            ->get();

        foreach ($abandoned as $invoice) {
            if ($invoice->isFreshDraft()) {
                $invoice->delete();
            }
        }
    }

    /**
     * Mark a document as saved only from the explicit Save controller action.
     * create(), numbering and internal recalculation must never set this.
     */
    protected function markSaved(CustomerInvoice $invoice): void
    {
        if ($invoice->saved_at === null) {
            $invoice->forceFill(['saved_at' => now()])->saveQuietly();

            AuditLogger::record([
                'event' => 'updated',
                'module' => $invoice->auditModule(),
                'invoice_number' => $invoice->auditInvoiceNumber(),
                'auditable_type' => $invoice->getMorphClass(),
                'auditable_id' => $invoice->getKey(),
                'old_values' => ['saved_at' => null],
                'new_values' => ['saved_at' => optional($invoice->saved_at)->toDateTimeString()],
            ]);
        }
    }

    /**
     * Drafts can be thrown away from the save/discard prompt even after a customer
     * or products were added; anything already posted, paid or moved is kept.
     */
    protected function isDiscardableDraft(CustomerInvoice $invoice): bool
    {
        // saved_at is the reliable marker: null only for the fresh create()
        // shell. Once the document has been saved it keeps its data on Discard.
        return $invoice->isFreshDraft();
    }

    /**
     * @return non-empty-string|null
     */
    protected function safeInternalRedirect(mixed $target): ?string
    {
        if (! is_string($target)) {
            return null;
        }

        $target = trim($target);
        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        return $target;
    }

    /**
     * @return non-empty-string
     */
    protected function indexRouteForInvoice(CustomerInvoice $invoice): string
    {
        return match (true) {
            (bool) $invoice->is_holding_invoice => 'holding-invoices.index',
            (bool) $invoice->is_packing_invoice => 'packing-slips.index',
            (bool) $invoice->is_credit_note => 'credit-notes.index',
            (bool) $invoice->is_debit_note => 'debit-notes.index',
            (bool) $invoice->is_quotation_invoice => 'quotations.index',
            (bool) $invoice->is_b2b_invoice => 'b2b-invoices.index',
            default => 'customer-invoices.index',
        };
    }

    public function post(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $timing = $this->timerLogService->timingFromRequest($request->all());

        try {
            $this->service->post($customerInvoice->fresh('lines'), $request->user(), $timing);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('customer-invoices.show', $customerInvoice)
            ->with('status', 'Invoice posted.');
    }

    public function pay(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0.01'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'cash_given' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'payment_ref' => ['nullable', 'string', 'max:100'],
            'staff_password' => ['required', 'string'],
            'remarks' => ['nullable', 'string'],
            'timer_started_at' => ['nullable', 'string', 'max:64'],
            'timer_ended_at' => ['nullable', 'string', 'max:64'],
            'timer_break_seconds' => ['nullable', 'integer', 'min:0'],
            'timer_breaks_json' => ['nullable', 'string'],
        ], [
            'staff_password.required' => 'Staff password is required.',
        ]);

        // Password-wise identity: whoever owns this staff password is Verified By.
        $verifier = User::findByStaffPassword($data['staff_password']);
        if (! $verifier) {
            return back()
                ->withInput($request->except('staff_password'))
                ->withErrors(['staff_password' => 'Invalid Staff Password.']);
        }

        $timing = $this->timerLogService->timingFromRequest($data);

        try {
            $this->service->pay($customerInvoice->fresh('lines'), $data, $verifier, $timing);
        } catch (ValidationException $e) {
            return back()->withInput($request->except('staff_password'))->withErrors($e->errors());
        }

        $paid = $customerInvoice->fresh() ?? $customerInvoice;

        if ($paid->is_debit_note) {
            // Keep the debit note form visible (read-only) after Pay instead of
            // sending the user to the read-only show page. Open the print overlay
            // (browser print) and, after printing, create a new debit note.
            return redirect()
                ->route('debit-notes.edit', $paid)
                ->with('status', 'Debit note payment registered. Status is Paid.')
                ->with('print_after_pay_id', $paid->id);
        }

        if ($paid->is_credit_note) {
            // Keep the credit note form visible (read-only) after Pay and open the
            // print overlay so a new credit note is generated after the popup closes
            // (print or cancel), same as the regular Pay flow.
            return redirect()
                ->route('credit-notes.edit', $paid)
                ->with('status', 'Credit note payment registered. Status is Paid.')
                ->with('print_after_pay_id', $paid->id);
        }

        // Stay on the paid bill (read-only) with its print overlay. Cancelling the
        // overlay returns to this invoice instead of opening a fresh draft bill.
        return redirect()
            ->route($this->editRouteFor($paid), $paid)
            ->with('status', 'Payment registered.')
            ->with('print_after_pay_id', $paid->id);
    }

    /**
     * Credit bill Credit Pay action: staff password opens the bill (draft → Open,
     * still unpaid), then the print preview opens on the next invoice.
     */
    protected function registerCreditPayment(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'staff_password' => ['required', 'string'],
        ], [
            'staff_password.required' => 'Staff password is required.',
        ]);

        // Password identifies the staff member; the owner is saved as Verified By.
        $verifier = User::findByStaffPassword($data['staff_password']);

        if (! $verifier) {
            return back()
                ->withInput()
                ->withErrors(['staff_password' => 'Invalid Staff Password.']);
        }

        try {
            $paid = $this->service->registerCreditPayment($invoice, $verifier);
        } catch (ValidationException $e) {
            return back()->withInput($request->except('staff_password'))->withErrors($e->errors());
        }

        // Stay on the paid bill with its print overlay, same as the Pay flow.
        return redirect()
            ->route($this->editRouteFor($paid), $paid)
            ->with('status', 'Credit payment registered.')
            ->with('print_after_pay_id', $paid->id);
    }

    public function print(CustomerInvoice $customerInvoice): View|Response|RedirectResponse
    {
        $customerInvoice->load([
            'customer',
            'doctor',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
        ]);

        // F10 print can pass live form expense before/without a full redirect save.
        if (request()->exists('expense_amt')) {
            $expenseAmt = round((float) request('expense_amt'), 2);
            $customerInvoice->expense_amt = $expenseAmt;
            $customerInvoice->expense = $expenseAmt;
        }
        if (request()->exists('expense_note')) {
            $expenseNote = trim((string) request('expense_note'));
            $customerInvoice->expense_note = $expenseNote === '' ? null : $expenseNote;
        }

        // Printed from the Customer Payments screen (row Print): also show how much of
        // this bill this payment settled and what is still owed. Plain invoice prints
        // (F10 from the invoice form) do not pass partner_payment, so they stay unchanged.
        $paymentContext = null;
        if (request()->filled('partner_payment')) {
            $printPayment = PartnerPayment::query()
                ->with(['lines' => fn ($query) => $query->where('customer_invoice_id', $customerInvoice->id)])
                ->find((int) request('partner_payment'));

            $paidLine = $printPayment?->lines->first();

            if ($paidLine) {
                $paymentContext = [
                    'name' => $printPayment->name,
                    'paid_amount' => round((float) $paidLine->amount_to_pay, 2),
                    'balance' => round((float) $paidLine->balance_after, 2),
                ];
            }
        }

        // HTML for tests / debugging / browser print preview: ?html=1 (or ?autoprint=1).
        if (request()->boolean('html') || request()->boolean('noprint') || request()->boolean('autoprint')) {
            return response()
                ->view('pharmacy.customer-invoices.print', [
                    'invoice' => $customerInvoice,
                    'pdfMode' => false,
                    'paymentContext' => $paymentContext,
                ])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        $html = view('pharmacy.customer-invoices.print', [
            'invoice' => $customerInvoice,
            'pdfMode' => true,
            'paymentContext' => $paymentContext,
        ])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html, [
                'page_size' => 'A4',
                'orientation' => 'Portrait',
                // The Blade sheet is a fixed 186 × 193 mm box at 12 mm / 8 mm, so the paper
                // format itself must not add margins.
                'margin_top' => '0',
                'margin_bottom' => '0',
                'margin_left' => '0',
                'margin_right' => '0',
                'viewport_size' => '794x1123',
            ]);
        } catch (\Throwable $e) {
            // The deployed server may not have wkhtmltopdf installed. Fall back to the
            // browser print view instead of a bare 500. Flutter endpoints stay strict.
            report($e);

            return redirect()
                ->route('customer-invoices.print', ['customer_invoice' => $customerInvoice->id, 'html' => 1])
                ->with('status', 'PDF engine unavailable — showing the browser print view.');
        }

        $filename = 'Tax Invoice '.$customerInvoice->displayNumber().'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Open Search: find other customer invoices and copy lines into the current draft.
     */
    public function openSearch(Request $request): View
    {
        $filters = $request->validate([
            'pharmacy_customer_id' => ['nullable', 'exists:pharmacy_customers,id'],
            'type' => ['nullable', 'in:customer,holding,packing'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'from' => ['nullable', 'integer', 'exists:customer_invoices,id'],
            'search' => ['nullable'],
        ]);

        $runSearch = $request->has('search');
        $invoices = collect();

        $fromInvoice = ! empty($filters['from'])
            ? CustomerInvoice::query()->find((int) $filters['from'])
            : null;

        // Type defaults from the bill Open Search was launched from.
        $type = $filters['type'] ?? match (true) {
            (bool) ($fromInvoice?->is_packing_invoice) => 'packing',
            (bool) ($fromInvoice?->is_holding_invoice) => 'holding',
            default => 'customer',
        };

        if ($runSearch) {
            $invoices = CustomerInvoice::query()
                ->with('customer')
                // customer = merged B2C + B2B sales bills.
                ->when(
                    $type === 'packing',
                    fn ($query) => $query->where('is_packing_invoice', true),
                    fn ($query) => $query->when(
                        $type === 'holding',
                        fn ($holdingQuery) => $holdingQuery->where('is_holding_invoice', true),
                        fn ($salesQuery) => $salesQuery->salesBills()
                    )
                )
                ->when(
                    ! empty($filters['pharmacy_customer_id']),
                    fn ($query) => $query->where('pharmacy_customer_id', (int) $filters['pharmacy_customer_id'])
                )
                ->when(
                    ! empty($filters['date_from']),
                    fn ($query) => $query->whereDate('invoice_date', '>=', $filters['date_from'])
                )
                ->when(
                    ! empty($filters['date_to']),
                    fn ($query) => $query->whereDate('invoice_date', '<=', $filters['date_to'])
                )
                ->where('state', '!=', 'cancelled')
                ->orderByDesc('invoice_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get();
        }

        return view('pharmacy.customer-invoices.open-search', [
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(['id', 'name']),
            'type' => $type,
            'filters' => [
                'pharmacy_customer_id' => $filters['pharmacy_customer_id'] ?? null,
                'type' => $type,
                'date_from' => $filters['date_from'] ?? now()->toDateString(),
                'date_to' => $filters['date_to'] ?? now()->toDateString(),
                'from' => $filters['from'] ?? null,
            ],
            'invoices' => $invoices,
            'runSearch' => $runSearch,
            'fromInvoice' => $fromInvoice,
            'backUrl' => $fromInvoice
                ? route($this->editRouteFor($fromInvoice), $fromInvoice)
                : route('customer-invoices.index'),
        ]);
    }

    /**
     * Copy all lines from a source bill onto the current draft (Open Search → Add All).
     */
    public function addLinesFrom(CustomerInvoice $customerInvoice, CustomerInvoice $source): RedirectResponse
    {
        $editRoute = $this->editRouteFor($customerInvoice);

        if (strtolower((string) $customerInvoice->state) === 'cancelled') {
            return redirect()
                ->route($editRoute, $customerInvoice)
                ->withErrors(['lines' => 'Cancelled invoices cannot be edited.']);
        }

        if ($customerInvoice->id === $source->id) {
            return redirect()
                ->route($editRoute, $customerInvoice)
                ->withErrors(['lines' => 'Choose a different invoice to copy lines from.']);
        }

        $source->load('lines');
        if ($source->lines->isEmpty()) {
            return redirect()
                ->route($editRoute, $customerInvoice)
                ->withErrors(['lines' => 'That bill has no lines to copy.']);
        }

        $previousAllocations = $this->service->stockAllocationSnapshot($customerInvoice->loadMissing('lines'));
        $customerInvoice->lines()->delete();
        $customerInvoice->unsetRelation('lines');

        $payload = $source->lines->map(fn ($line) => [
            'medicine_id' => $line->medicine_id,
            'potency_id' => $line->potency_id,
            'company_id' => $line->company_id,
            'packing_id' => $line->packing_id,
            'group_id' => $line->group_id,
            'rack_id' => $line->rack_id,
            'entry_stock_id' => $line->entry_stock_id,
            'batch' => $line->batch,
            'mfg' => $line->mfg,
            'exp' => optional($line->exp)->toDateString(),
            'qty' => $line->qty,
            'mrp' => $line->mrp,
            'discount_percent' => $line->discount_percent,
            'tax_percent' => $line->tax_percent,
            'unit_tp' => $line->unit_tp,
            'unit_p' => $line->unit_p,
            'tax_amt' => $line->tax_amt,
            'total' => $line->total,
            'hsn' => $line->hsn,
            'stock_in_hand' => $line->stock_in_hand,
            'stock_allocated' => true,
        ])->all();

        $this->syncLines($customerInvoice, $payload);
        $this->service->recalculate($customerInvoice->fresh('lines'));
        $this->service->resyncStockAllocations($customerInvoice->fresh('lines'), $previousAllocations);

        return redirect()
            ->route($editRoute, $customerInvoice)
            ->with('status', 'Lines copied from '.$source->displayNumber().'.');
    }

    /**
     * HSN tax / E-Way report for a single customer invoice bill.
     */
    public function eWayReport(CustomerInvoice $customerInvoice): View|Response
    {
        $customerInvoice->load(['customer', 'lines']);

        $grouped = [];
        foreach ($customerInvoice->lines as $line) {
            $hsn = trim((string) ($line->hsn ?? ''));
            if ($hsn === '') {
                $hsn = '—';
            }
            $tax = round((float) ($line->tax_percent ?? 0), 2);
            $key = $hsn.'|'.number_format($tax, 2, '.', '');

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'hsn' => $hsn,
                    'qty' => 0.0,
                    'tax' => $tax,
                    'tax_amt' => 0.0,
                    'total' => 0.0,
                ];
            }

            $grouped[$key]['qty'] += (float) ($line->qty ?? 0);
            $grouped[$key]['tax_amt'] += (float) ($line->tax_amt ?? 0);
            $grouped[$key]['total'] += (float) ($line->total ?? 0);
        }

        ksort($grouped);
        $rows = collect(array_values($grouped));
        $totalTaxAmt = round((float) $rows->sum('tax_amt'), 2);
        $totalAmount = round((float) $rows->sum('total'), 2);

        $payload = [
            'invoice' => $customerInvoice,
            'rows' => $rows,
            'totalTaxAmt' => $totalTaxAmt,
            'totalAmount' => $totalAmount,
        ];

        if (request()->boolean('html') || request()->boolean('noprint')) {
            return view('pharmacy.customer-invoices.e-way-report', $payload + ['pdfMode' => false]);
        }

        $html = view('pharmacy.customer-invoices.e-way-report', $payload + ['pdfMode' => true])->render();

        $pdf = $this->wkhtmlToPdf->fromHtml($html, [
            'page_size' => 'A4',
            'orientation' => 'Portrait',
            'margin_top' => '12mm',
            'margin_bottom' => '12mm',
            'margin_left' => '12mm',
            'margin_right' => '12mm',
            'smart_shrinking' => true,
        ]);

        $filename = 'E-Way Report - '.$customerInvoice->displayNumber().'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    protected function form(CustomerInvoice $invoice, string $view = 'pharmacy.customer-invoices.form'): View
    {
        $invoice->loadMissing(['billedByUser', 'verifiedByUser', 'customer']);

        return view($view, [
            'invoice' => $invoice,
            'customers' => PharmacyMasterOptions::customers(),
            'doctors' => PharmacyMasterOptions::doctors(),
            'responsibles' => PharmacyMasterOptions::responsibles(),
            'discounts' => CustomerDiscount::query()->orderBy('name')->get(['id', 'name']),
            // Master → customer invoice lines (Product, Potency, Pack, Company, Group, Rack).
            'medicines' => PharmacyMasterOptions::sellableMedicines(),
            'potencies' => PharmacyMasterOptions::potencies(),
            'packings' => PharmacyMasterOptions::packings(),
            'companies' => PharmacyMasterOptions::companies(),
            'groups' => PharmacyMasterOptions::groups(),
            'racks' => PharmacyMasterOptions::racks(),
            // Group master → Group Link / Potency Link for CI autofill of Group, Tax, HSN.
            ...$this->groupWiseLinks->formPayload(),
            // Customer Group Discount (Price Category) → line discount % autofill.
            ...$this->customerGroupDiscounts->formPayload(),
            'stocks' => EntryStock::query()
                ->with(['medicine:id,name', 'rack:id,name'])
                ->whereRaw('(stock - hold_qty) > 0')
                ->orderByDesc('id')
                ->limit(100)
                ->get(['id', 'medicine_id', 'rack_id', 'batch', 'stock', 'hold_qty', 'mrp', 'exp_date']),
            // Qty already deducted from entry stock for saved lines — Search Stock only
            // needs to subtract the unsaved difference on top of the DB stock.
            'savedStockAllocations' => $invoice->exists
                ? $this->service->stockAllocationSnapshot($invoice->loadMissing('lines'))
                : [],
            'holdBills' => CustomerInvoice::query()
                ->with(['customer:id,name'])
                ->where('is_holding_invoice', true)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'invoice_number', 'sequence_name', 'invoice_date', 'pharmacy_customer_id']),
            'packingSlips' => CustomerInvoice::query()
                ->with(['customer:id,name'])
                ->where('is_packing_invoice', true)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'invoice_number', 'sequence_name', 'invoice_date', 'pharmacy_customer_id']),
            'lookupInvoices' => CustomerInvoice::query()
                ->with(['customer:id,name'])
                ->where('is_holding_invoice', false)
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'invoice_number', 'sequence_name', 'invoice_date', 'pharmacy_customer_id']),
            'routePrefix' => 'customer-invoices',
            'workTimerState' => $invoice->id
                ? session('cci_work_timer_'.$invoice->id)
                : null,
        ]);
    }

    /**
     * Keep Start/End work-timer state across Save redirects in edit mode.
     */
    protected function rememberWorkTimerState(Request $request, int $invoiceId): void
    {
        $startedAt = trim((string) $request->input('timer_started_at', ''));
        $endedAt = trim((string) $request->input('timer_ended_at', ''));
        $status = trim((string) $request->input('timer_status', ''));
        $workMs = (int) $request->input('timer_work_ms', 0);

        if ($startedAt === '' && $endedAt === '' && $status === '') {
            return;
        }

        if ($status === '' && $endedAt !== '') {
            $status = 'ended';
        }
        if ($status === '' && $startedAt !== '') {
            $status = 'running';
        }

        $breaks = json_decode((string) $request->input('timer_breaks_json', '[]'), true);
        if (! is_array($breaks)) {
            $breaks = [];
        }

        session([
            'cci_work_timer_'.$invoiceId => [
                'status' => $status ?: 'idle',
                'startedAt' => $startedAt !== '' ? $startedAt : null,
                'endedAt' => $endedAt !== '' ? $endedAt : null,
                'holdStartedAt' => null,
                'totalBreakSeconds' => max(0, (int) $request->input('timer_break_seconds', 0)),
                'breaks' => $breaks,
                'segmentStartedAt' => null,
                'accumulatedWorkMs' => max(0, $workMs),
            ],
        ]);
    }

    protected function validatedHeader(Request $request): array
    {
        $header = $request->validate([
            // Optional — walk-in / cash bills may omit customer name.
            'pharmacy_customer_id' => ['nullable', 'exists:pharmacy_customers,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => [
                Rule::requiredIf(fn () => $request->input('payment_mode') === 'credit'),
                'nullable',
                'exists:pharmacy_responsibles,id',
            ],
            'pharmacy_doctor_id' => ['nullable', 'exists:pharmacy_doctors,id'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'discount_type' => ['nullable', 'in:percentage,amount'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'expense_note' => ['nullable', 'string', 'max:255'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
            'is_credit_customer' => ['nullable', 'boolean'],
        ], [
            'pharmacy_customer_id.exists' => 'Select a valid customer.',
            'payment_mode.required' => 'Payment mode is required.',
            'responsible_person_id.required' => 'Responsible person is required for Credit payment mode.',
        ]);
        $header['expiry_medicine'] = $request->boolean('expiry_medicine');
        $header['product_search_enabled'] = $request->boolean('product_search_enabled');
        $header['discount_type'] = $header['discount_type'] ?? 'percentage';
        $header['discount_rate'] = $header['discount_rate'] ?? 0;
        $header['discount_total'] = $header['discount_total'] ?? 0;
        $header['expense_amt'] = (float) ($header['expense_amt'] ?? 0);
        $header['expense_note'] = isset($header['expense_note']) ? trim((string) $header['expense_note']) : null;
        if ($header['expense_note'] === '') {
            $header['expense_note'] = null;
        }
        // If staff typed a number into Expense Note and left Amt empty, treat it as the amount.
        if (
            $header['expense_amt'] <= 0.00001
            && $header['expense_note'] !== null
            && preg_match('/^\d+(?:\.\d{1,2})?$/', $header['expense_note']) === 1
        ) {
            $header['expense_amt'] = round((float) $header['expense_note'], 2);
            $header['expense_note'] = null;
        }
        $header['expense'] = $header['expense_amt'];
        if ($request->user()) {
            $header['billed_by'] = $request->user()->id;
        }

        // Picking a customer decides the bill type; with no customer yet the flag is
        // left alone so a new B2B draft does not fall out of the B2B list on first save.
        $customerId = $header['pharmacy_customer_id'] ?? null;
        if ($customerId) {
            $customer = PharmacyCustomer::query()
                ->whereKey($customerId)
                ->first(['id', 'is_b2b', 'discount_category_id']);
            if ($customer) {
                $header['is_b2b_invoice'] = (bool) $customer->is_b2b;
                // Inherit price category for product-wise Customer Group Discount when blank.
                if (empty($header['discount_category_id']) && $customer->discount_category_id) {
                    $header['discount_category_id'] = (int) $customer->discount_category_id;
                }
            }
        }

        return $header;
    }

    /**
     * Non-blank lines must include product, potency, company, pack, group, qty, MRP.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function validatedLines(Request $request): array
    {
        $raw = $request->input('lines', []);
        if (! is_array($raw)) {
            return [];
        }

        $lines = [];
        foreach ($raw as $index => $line) {
            if (! is_array($line) || $this->isBlankLine($line)) {
                continue;
            }

            // Stock-search picks may post entry_stock_id with empty selects — fill from batch.
            if (! empty($line['entry_stock_id'])) {
                $stock = EntryStock::query()->find($line['entry_stock_id']);
                if ($stock) {
                    $line['medicine_id'] = ($line['medicine_id'] ?? null) ?: $stock->medicine_id;
                    $line['potency_id'] = ($line['potency_id'] ?? null) ?: $stock->potency_id;
                    $line['company_id'] = ($line['company_id'] ?? null) ?: $stock->company_id;
                    $line['packing_id'] = ($line['packing_id'] ?? null) ?: $stock->packing_id;
                    $line['group_id'] = ($line['group_id'] ?? null) ?: $stock->group_id;
                    $line['rack_id'] = ($line['rack_id'] ?? null) ?: $stock->rack_id;
                    $line['batch'] = ($line['batch'] ?? null) ?: $stock->batch;
                    $line['mrp'] = ($line['mrp'] ?? null) !== null && $line['mrp'] !== ''
                        ? $line['mrp']
                        : $stock->mrp;
                    $line['hsn'] = ($line['hsn'] ?? null) ?: $stock->hsn_code;
                    $line['tax_percent'] = ($line['tax_percent'] ?? null) !== null && $line['tax_percent'] !== ''
                        ? $line['tax_percent']
                        : ($stock->gst_percent ?? 0);
                }
            }

            // Do not seed Group from Product master alone — wait for Group Link combination match.

            $line['mfg'] = $this->normalizeMonthYearString($line['mfg'] ?? null);
            $line['exp'] = $this->normalizeExpiryDate($line['exp'] ?? null);

            $lines[$index] = $line;
        }

        if ($lines === []) {
            return [];
        }

        // Group wise linking: fill Group / Tax / HSN when the form left them blank/default.
        $lines = $this->applyGroupWiseLinkDefaults($lines);
        // Customer Group Discount: autofill line discount % for the customer's price category.
        $lines = $this->applyCustomerGroupDiscountDefaults($request, $lines);

        return validator(
            ['lines' => $lines],
            [
                'lines' => ['array'],
                'lines.*.medicine_id' => ['required', 'exists:pharmacy_medicines,id'],
                'lines.*.potency_id' => ['required', 'exists:pharmacy_potencies,id'],
                'lines.*.company_id' => ['required', 'exists:pharmacy_companies,id'],
                'lines.*.packing_id' => ['required', 'exists:pharmacy_packings,id'],
                'lines.*.group_id' => ['required', 'exists:pharmacy_groups,id'],
                'lines.*.qty' => ['required', 'numeric', 'gt:0'],
                'lines.*.mrp' => ['required', 'numeric', 'gt:0'],
                'lines.*.rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
                'lines.*.entry_stock_id' => ['nullable', 'exists:entry_stocks,id'],
                'lines.*.batch' => ['nullable', 'string', 'max:100'],
                'lines.*.mfg' => ['nullable', 'string', 'max:20', 'regex:/^\d{2}\/\d{4}$/'],
                'lines.*.exp' => ['nullable', 'date'],
                'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'lines.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
                'lines.*.unit_tp' => ['nullable', 'numeric', 'min:0'],
                'lines.*.unit_p' => ['nullable', 'numeric', 'min:0'],
                'lines.*.tax_amt' => ['nullable', 'numeric', 'min:0'],
                'lines.*.total' => ['nullable', 'numeric', 'min:0'],
                'lines.*.hsn' => ['nullable', 'string', 'max:50'],
                'lines.*.stock_in_hand' => ['nullable', 'numeric', 'min:0'],
            ],
            [
                'lines.*.medicine_id.required' => 'Product is required.',
                'lines.*.potency_id.required' => 'Potency is required.',
                'lines.*.company_id.required' => 'Company is required.',
                'lines.*.packing_id.required' => 'Pack is required.',
                'lines.*.group_id.required' => 'Group is required.',
                'lines.*.qty.required' => 'Qty is required.',
                'lines.*.qty.gt' => 'Qty must be greater than zero.',
                'lines.*.mrp.required' => 'MRP is required.',
                'lines.*.mrp.gt' => 'MRP must be greater than zero.',
            ]
        )->validate()['lines'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    protected function applyGroupWiseLinkDefaults(array $lines): array
    {
        foreach ($lines as $index => $line) {
            $medicineId = filled($line['medicine_id'] ?? null) ? (int) $line['medicine_id'] : null;
            if (! $medicineId) {
                continue;
            }

            // Do not invent masters from Product alone — resolve only from entered line values
            // (same as Supplier Invoice: Group/Tax/HSN after Group Link combination match).
            // Stock-picked lines already carry batch gst/hsn — only fill gaps.
            $resolved = $this->groupWiseLinks->resolve(
                $medicineId,
                filled($line['potency_id'] ?? null) ? (int) $line['potency_id'] : null,
                filled($line['packing_id'] ?? null) ? (int) $line['packing_id'] : null,
                filled($line['company_id'] ?? null) ? (int) $line['company_id'] : null,
                filled($line['group_id'] ?? null) ? (int) $line['group_id'] : null,
            );

            // Link resolution is source of truth for Group / Tax / HSN autofill.
            if ($resolved['group_id']) {
                $lines[$index]['group_id'] = $resolved['group_id'];
            }

            $tax = $line['tax_percent'] ?? null;
            if (($tax === null || $tax === '' || (float) $tax <= 0) && $resolved['tax'] !== null) {
                $lines[$index]['tax_percent'] = $resolved['tax'];
            }

            if (! filled($line['hsn'] ?? null) && filled($resolved['hsn'] ?? null)) {
                $lines[$index]['hsn'] = $resolved['hsn'];
            }
        }

        return $lines;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    protected function applyCustomerGroupDiscountDefaults(Request $request, array $lines): array
    {
        $categoryId = filled($request->input('discount_category_id'))
            ? (int) $request->input('discount_category_id')
            : null;

        if (! $categoryId && filled($request->input('pharmacy_customer_id'))) {
            $categoryId = PharmacyCustomer::query()
                ->whereKey((int) $request->input('pharmacy_customer_id'))
                ->value('discount_category_id');
            $categoryId = $categoryId ? (int) $categoryId : null;
        }

        foreach ($lines as $index => $line) {
            $medicineId = filled($line['medicine_id'] ?? null) ? (int) $line['medicine_id'] : null;
            $companyId = filled($line['company_id'] ?? null) ? (int) $line['company_id'] : null;
            $groupId = filled($line['group_id'] ?? null) ? (int) $line['group_id'] : null;
            $potencyId = filled($line['potency_id'] ?? null) ? (int) $line['potency_id'] : null;
            $packingId = filled($line['packing_id'] ?? null) ? (int) $line['packing_id'] : null;

            // No Group Link match: if a unique CGD rule encodes this combination, fill Group from it.
            if (! $groupId) {
                $inferredGroupId = $this->customerGroupDiscounts->inferGroupId(
                    $categoryId,
                    $companyId,
                    $potencyId,
                    $packingId,
                );
                if ($inferredGroupId) {
                    $lines[$index]['group_id'] = $inferredGroupId;
                    $groupId = $inferredGroupId;

                    $linked = $this->groupWiseLinks->resolve(
                        $medicineId,
                        $potencyId,
                        $packingId,
                        $companyId,
                        $inferredGroupId,
                    );
                    $tax = $line['tax_percent'] ?? null;
                    if (($tax === null || $tax === '' || (float) $tax <= 0) && $linked['tax'] !== null) {
                        $lines[$index]['tax_percent'] = $linked['tax'];
                    }
                    if (! filled($line['hsn'] ?? null) && filled($linked['hsn'] ?? null)) {
                        $lines[$index]['hsn'] = $linked['hsn'];
                    }
                }
            }

            // Resolve even when category is blank — sole/unique matching price category is inferred.
            $resolved = $this->customerGroupDiscounts->resolve(
                $categoryId,
                $companyId,
                $groupId,
                $potencyId,
                $packingId,
            );

            if ($resolved === null) {
                continue;
            }

            $current = $line['discount_percent'] ?? null;
            if ($current === null || $current === '' || (float) $current <= 0) {
                $lines[$index]['discount_percent'] = $resolved;
            }
        }

        return $lines;
    }

    /**
     * Truly empty template rows are skipped. Rows with qty/MRP but no product
     * are validated so the user gets a clear error (customer itself is optional).
     *
     * @param  array<string, mixed>  $line
     */
    protected function isBlankLine(array $line): bool
    {
        if (! empty($line['medicine_id']) || ! empty($line['entry_stock_id'])) {
            return false;
        }

        $qty = (float) ($line['qty'] ?? 0);
        $mrp = (float) ($line['mrp'] ?? 0);
        $hasMasters = ! empty($line['potency_id'])
            || ! empty($line['company_id'])
            || ! empty($line['packing_id'])
            || ! empty($line['group_id'])
            || ! empty($line['rack_id'])
            || filled($line['batch'] ?? null);

        return $qty <= 0 && $mrp <= 0 && ! $hasMasters;
    }

    /**
     * Normalize typed values like 1222 or 12/22 into MM/YYYY.
     */
    private function normalizeMonthYearString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})(?:-\d{2})?$/', $value, $iso)) {
            return $iso[2].'/'.$iso[1];
        }

        if (preg_match('/^(\d{4})$/', $value, $digits)) {
            $month = (int) substr($digits[1], 0, 2);
            $year = (int) substr($digits[1], 2, 2);
            if ($month >= 1 && $month <= 12) {
                return sprintf('%02d/20%02d', $month, $year);
            }
        }

        if (preg_match('/^(\d{1,2})\/(\d{2})$/', $value, $short)) {
            $month = (int) $short[1];
            if ($month >= 1 && $month <= 12) {
                return sprintf('%02d/20%s', $month, $short[2]);
            }
        }

        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $value, $full)) {
            $month = (int) $full[1];
            if ($month >= 1 && $month <= 12) {
                return sprintf('%02d/%04d', $month, (int) $full[2]);
            }
        }

        // Day/month/year (e.g. 1/12/2022 → 12/2022) — matches stock import / Odoo sheet style.
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2}|\d{4})$/', $value, $dmy)) {
            $day = (int) $dmy[1];
            $month = (int) $dmy[2];
            $year = (int) $dmy[3];
            if ($year < 100) {
                $year += 2000;
            }
            if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
                return sprintf('%02d/%04d', $month, $year);
            }
        }

        return $value;
    }

    /**
     * Accept MM/YYYY (or ISO date) and store expiry as the last day of that month.
     */
    private function normalizeExpiryDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        $monthYear = $this->normalizeMonthYearString($value);
        if (is_string($monthYear) && preg_match('/^(\d{2})\/(\d{4})$/', $monthYear, $match)) {
            return Carbon::create((int) $match[2], (int) $match[1], 1)->endOfMonth()->toDateString();
        }

        return $value;
    }

    protected function syncLines(CustomerInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if ($this->isBlankLine($line)) {
                continue;
            }
            if (empty($line['medicine_id']) && empty($line['entry_stock_id'])) {
                continue;
            }

            $stock = null;
            if (! empty($line['entry_stock_id'])) {
                $stock = EntryStock::query()->find($line['entry_stock_id']);
            }

            $medicineId = ! empty($line['medicine_id']) ? $line['medicine_id'] : $stock?->medicine_id;
            // Pick a batch automatically when product is set without stock id.
            if (! $stock && $medicineId) {
                $stock = EntryStock::query()
                    ->where('medicine_id', $medicineId)
                    ->whereRaw('(stock - hold_qty) > 0')
                    ->tap(fn ($query) => DbCompat::orderByNullsLast($query, 'exp_date'))
                    ->orderBy('id')
                    ->first();
            }

            $mrp = (float) ($line['mrp'] ?? $stock?->mrp ?? 0);
            $stockInHand = $line['stock_in_hand'] ?? null;
            if ($stockInHand === null || $stockInHand === '') {
                $stockInHand = $medicineId
                    ? EntryStock::query()
                        ->where('medicine_id', $medicineId)
                        ->get()
                        ->sum(fn (EntryStock $entry) => $entry->availableQty())
                    : ($stock?->availableQty() ?? 0);
            }

            $receivedQty = $line['received_qty'] ?? $line['qty'] ?? 0;
            $qty = $line['qty'] ?? $receivedQty;
            $mfg = $line['mfg'] ?? $stock?->mfd_date;
            if (is_string($mfg) && $mfg !== '') {
                $mfg = $this->normalizeMonthYearString($mfg) ?? $mfg;
            }
            $exp = $line['exp'] ?? $stock?->exp_date;
            if ($exp !== null && $exp !== '') {
                $exp = $this->normalizeExpiryDate($exp) ?? $exp;
            }

            $invoice->lines()->create([
                'medicine_id' => $medicineId,
                'potency_id' => $line['potency_id'] ?? $stock?->potency_id,
                'company_id' => $line['company_id'] ?? $stock?->company_id,
                'packing_id' => $line['packing_id'] ?? $stock?->packing_id,
                'group_id' => $line['group_id'] ?? $stock?->group_id,
                'rack_id' => $line['rack_id'] ?? $stock?->rack_id,
                'entry_stock_id' => $stock?->id,
                'stock_in_hand' => $stockInHand,
                'batch' => $line['batch'] ?? $stock?->batch,
                'mfg' => $mfg,
                'exp' => $exp,
                'mrp' => $mrp,
                'qty' => $qty,
                'ordered_qty' => $line['ordered_qty'] ?? 0,
                'received_qty' => $receivedQty,
                'free_qty' => $line['free_qty'] ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'unit_tp' => $line['unit_tp'] ?? $mrp,
                'unit_p' => $line['unit_p'] ?? $mrp,
                'tax_percent' => $line['tax_percent'] ?? $stock?->gst_percent ?? 0,
                'tax_amt' => $line['tax_amt'] ?? 0,
                'total' => $line['total'] ?? 0,
                'hsn' => $line['hsn'] ?? $stock?->hsn_code,
            ]);
        }
    }

    protected function editRouteFor(CustomerInvoice $invoice): string
    {
        return match (true) {
            (bool) $invoice->is_holding_invoice => 'holding-invoices.edit',
            (bool) $invoice->is_packing_invoice => 'packing-slips.edit',
            (bool) $invoice->is_credit_note => 'credit-notes.edit',
            (bool) $invoice->is_debit_note => 'debit-notes.edit',
            (bool) $invoice->is_quotation_invoice => 'quotations.edit',
            (bool) $invoice->is_b2b_invoice => 'b2b-invoices.edit',
            default => 'customer-invoices.edit',
        };
    }
}
