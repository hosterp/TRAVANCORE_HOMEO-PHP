<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Services\Pharmacy\GroupWiseLinkResolver;
use App\Services\Pharmacy\SupplierInvoiceService;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Auditing\AuditLogger;
use App\Support\DbCompat;
use App\Support\PharmacyMasterOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierInvoiceController extends Controller
{
    public function __construct(
        private readonly SupplierInvoiceService $service,
        private readonly WkhtmlToPdf $wkhtmlToPdf,
        private readonly GroupWiseLinkResolver $groupWiseLinks,
    ) {}

    /**
     * Supplier invoice tree — Odoo-style window views via ?view=unpaid|paid|cancelled.
     */
    public function index(Request $request): View
    {
        $view = strtolower(trim((string) $request->input('view', 'all')));
        if (! in_array($view, ['all', 'unpaid', 'paid', 'cancelled'], true)) {
            $view = 'all';
        }

        $q = trim((string) $request->input('q', ''));
        $dateFrom = $this->normalizeIndexDateFilter(trim((string) $request->input('date_from', '')));
        $dateTo = $this->normalizeIndexDateFilter(trim((string) $request->input('date_to', '')));
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $query = SupplierInvoice::query()->with('supplier');

        match ($view) {
            // Unpaid bills: drafts and posted bills awaiting payment.
            'unpaid' => $query->whereIn('state', ['draft', 'posted']),
            'paid' => $query->where('state', 'paid'),
            'cancelled' => $query->where('state', 'cancelled'),
            default => null,
        };

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function (Builder $inner) use ($like): void {
                DbCompat::whereLike($inner, 'pharmacy_inv_no', $like);
                DbCompat::orWhereLike($inner, 'supplier_invoice_no', $like);
                if ($inner->getConnection()->getDriverName() === 'pgsql') {
                    $inner->orWhereRaw('CAST(id AS TEXT) ILIKE ?', [$like]);
                } else {
                    $inner->orWhereRaw('CAST(id AS CHAR) LIKE ?', [$like]);
                }
                $inner->orWhereHas('supplier', function (Builder $supplier) use ($like): void {
                    DbCompat::whereLike($supplier, 'name', $like);
                });
            });
        }

        if ($dateFrom !== null) {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }
        if ($dateTo !== null) {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }

        $titles = [
            'unpaid' => 'Unpaid Bills',
            'paid' => 'Paid Bills',
            'cancelled' => 'Cancelled Bills',
            'all' => 'Supplier Invoices',
        ];

        return view('pharmacy.supplier-invoices.index', [
            'invoices' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'activeView' => $view,
            'title' => $titles[$view],
            'q' => $q,
            'dateFrom' => $dateFrom ?? '',
            'dateTo' => $dateTo ?? '',
            'windowViews' => [
                'all' => 'All Bills',
                'unpaid' => 'Unpaid Bills',
                'paid' => 'Paid Bills',
                'cancelled' => 'Cancelled Bills',
            ],
        ]);
    }

    private function normalizeIndexDateFilter(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $raw);
                if ($parsed !== false) {
                    return $parsed->toDateString();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
            return $raw;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Supplier Bill Details list (nav) — Odoo supplier.bill.details tree.
     */
    public function billDetails(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $invoices = $this->billDetailsQuery($q)
            ->with(['supplier', 'lines.company'])
            ->paginate(40)
            ->withQueryString();

        return view('pharmacy.supplier-invoices.bill-details', [
            'invoices' => $invoices,
            'q' => $q,
        ]);
    }

    /**
     * Supplier Bill Details → New (Odoo supplier.bill.details form, not full SI editor).
     */
    public function billDetailsCreate(): RedirectResponse
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        return redirect()->route('supplier-invoices.bill-details.show', $invoice);
    }

    /**
     * Supplier Bill Details form (nav) — Odoo supplier.bill.details form sheet.
     */
    public function billDetailsShow(SupplierInvoice $supplierInvoice): View
    {
        $supplierInvoice->load([
            'supplier',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        $ids = $this->billDetailsQuery()->pluck('id')->all();
        $total = count($ids);
        $index = array_search($supplierInvoice->id, $ids, true);
        $position = $index === false ? 0 : $index + 1;

        return view('pharmacy.supplier-invoices.bill-details-form', [
            'invoice' => $supplierInvoice,
            'position' => $position,
            'total' => $total,
            'prevId' => $index !== false && $index > 0 ? $ids[$index - 1] : null,
            'nextId' => $index !== false && $index < $total - 1 ? $ids[$index + 1] : null,
            'suppliers' => PharmacySupplier::query()->orderBy('name')->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'isNew' => $supplierInvoice->state === 'draft'
                && ! filled($supplierInvoice->supplier_invoice_no)
                && ! $supplierInvoice->pharmacy_supplier_id,
        ]);
    }

    /**
     * Save header fields from the Bill Details form (stay on this page).
     */
    public function billDetailsUpdate(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        abort_if($supplierInvoice->state === 'cancelled', 422, 'Cancelled bills cannot be edited.');

        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'total_box' => ['nullable', 'integer', 'min:0'],
            'supplier_invoice_no' => ['required', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
        ], [
            'pharmacy_supplier_id.required' => 'Supplier is required.',
            'supplier_invoice_no.required' => 'Invoice No is required.',
        ]);

        $supplierInvoice->fill($data);
        $supplierInvoice->save();

        return redirect()
            ->route('supplier-invoices.bill-details.show', $supplierInvoice)
            ->with('status', 'Supplier bill details saved.');
    }

    /**
     * @return Builder<SupplierInvoice>
     */
    private function billDetailsQuery(string $q = ''): Builder
    {
        return SupplierInvoice::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like) {
                    DbCompat::whereLike($inner, 'supplier_invoice_no', $like);
                    DbCompat::orWhereLike($inner, 'pharmacy_inv_no', $like);
                    DbCompat::orWhereLike($inner, 'po_number', $like);
                    $inner->orWhereHas('supplier', function ($supplier) use ($like): void {
                        DbCompat::whereLike($supplier, 'name', $like);
                    })->orWhereHas('lines.company', function ($company) use ($like): void {
                        DbCompat::whereLike($company, 'name', $like);
                    });
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');
    }

    public function create(Request $request): RedirectResponse
    {
        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $redirect = redirect()->route('supplier-invoices.edit', $invoice);

        // Mark this draft as freshly created so Discard can remove it, while
        // Discard on an already saved/existing invoice only drops unsaved edits.
        session()->put('supplier_invoice_new_id', $invoice->id);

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
        $invoice = SupplierInvoice::query()->create($this->validatedHeader($request) + ['state' => 'draft']);
        $this->syncLines($invoice, $this->validatedLines($request));
        $this->service->recalculate($invoice);
        $this->service->syncStockFromInvoice($invoice->fresh('lines'));

        $this->markSaved($invoice);
        session()->forget('supplier_invoice_new_id');

        // New button prompt: "save this invoice" continues to the next bill after saving.
        if ($navAfterSave = $this->safeInternalRedirect($request->input('nav_after_save'))) {
            return redirect($navAfterSave)->with('status', 'Supplier invoice saved.')->with('saved', true);
        }

        return redirect()->route('supplier-invoices.edit', $invoice)->with('status', 'Supplier invoice created.')->with('saved', true);
    }

    public function show(SupplierInvoice $supplierInvoice): View
    {
        // Use the same form layout as edit (including paid). Keep the legacy
        // summary page only for cancelled bills that cannot open the form.
        if ($supplierInvoice->state === 'cancelled') {
            $supplierInvoice->load([
                'supplier',
                'lines.medicine',
                'lines.potency',
                'lines.packing',
                'lines.company',
                'lines.group',
                'lines.rack',
            ]);

            return view('pharmacy.supplier-invoices.show', [
                'invoice' => $supplierInvoice,
                'groups' => PharmacyGroup::orderBy('name')->get(),
            ]);
        }

        $supplierInvoice->load('lines');

        return $this->form($supplierInvoice);
    }

    public function print(SupplierInvoice $supplierInvoice): View|Response
    {
        $supplierInvoice->load([
            'supplier',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        // HTML preview for debugging / tests: ?html=1 (or ?autoprint=1).
        if (request()->boolean('html') || request()->boolean('noprint') || request()->boolean('autoprint')) {
            return view('pharmacy.supplier-invoices.print', [
                'invoice' => $supplierInvoice,
                'pdfMode' => false,
            ]);
        }

        $html = view('pharmacy.supplier-invoices.print', [
            'invoice' => $supplierInvoice,
            'pdfMode' => true,
        ])->render();

        $pdf = $this->wkhtmlToPdf->fromHtml($html);
        $filename = 'Supplier Invoice '.$supplierInvoice->displayNumber().'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function edit(SupplierInvoice $supplierInvoice): View|RedirectResponse
    {
        if ($supplierInvoice->state === 'cancelled') {
            return redirect()->route('supplier-invoices.show', $supplierInvoice)
                ->withErrors(['state' => 'Cancelled invoices cannot be edited.']);
        }

        // Keep paid bills on the same form layout (Paid status stays Paid).
        $supplierInvoice->load('lines');

        return $this->form($supplierInvoice);
    }

    /**
     * Form-style bill preview for Open Search / dialog view (does not change state).
     */
    public function preview(SupplierInvoice $supplierInvoice): View
    {
        $supplierInvoice->load([
            'supplier',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        return view('pharmacy.supplier-invoices.partials.bill-preview', [
            'invoice' => $supplierInvoice,
        ]);
    }

    public function update(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        if ($supplierInvoice->state === 'cancelled') {
            return back()->withErrors(['state' => 'Cancelled invoices cannot be edited.']);
        }

        if ($supplierInvoice->state === 'paid' && ! $request->boolean('pay_after_save')) {
            return back()->withErrors(['state' => 'Paid invoices cannot be edited.']);
        }

        // Validate before deleting lines — otherwise a failed save wipes the grid.
        $header = $this->validatedHeader($request);
        $previousNameSnapshots = $this->lineMasterNameSnapshots($supplierInvoice);
        $lines = $this->validatedLines($request, $previousNameSnapshots);
        $previousUids = $supplierInvoice->lines()->pluck('line_uid')->filter()->values();

        $supplierInvoice->update($header);
        $supplierInvoice->lines()->delete();
        $this->syncLines($supplierInvoice, $lines);
        $this->service->recalculate($supplierInvoice->fresh());
        $this->service->syncStockFromInvoice($supplierInvoice->fresh('lines'));

        $keptUids = $supplierInvoice->lines()->pluck('line_uid')->filter();
        $this->service->removeOrphanStock($previousUids->diff($keptUids));
        $this->markSaved($supplierInvoice);

        // Pay password submit: save lines first, then register payment and open print.
        if ($request->boolean('pay_after_save')) {
            $fresh = $supplierInvoice->fresh('lines') ?? $supplierInvoice;
            $balance = round((float) ($fresh->balance ?? $fresh->total ?? 0), 2);
            if ($balance > 0) {
                $request->merge([
                    'payment_amount' => $balance,
                    'cash_given' => $request->input('cash_given', $balance),
                    'payment_mode' => $request->input('payment_mode', 'cash'),
                    'payment_date' => $request->input('payment_date', now()->toDateString()),
                    'payment_ref' => $request->input('payment_ref', $fresh->displayNumber()),
                ]);
            }

            return $this->pay($request, $fresh);
        }

        session()->forget('supplier_invoice_new_id');

        // New button prompt: "save this invoice" continues to the next bill after saving.
        if ($navAfterSave = $this->safeInternalRedirect($request->input('nav_after_save'))) {
            return redirect($navAfterSave)->with('status', 'Supplier invoice saved.')->with('saved', true);
        }

        $redirect = redirect()
            ->route(
                'supplier-invoices.edit',
                $request->boolean('wizard')
                    ? ['supplier_invoice' => $supplierInvoice, 'wizard' => 1]
                    : $supplierInvoice
            )
            ->with('status', 'Updated.')
            ->with('saved', true);

        if ($request->boolean('open_pay')) {
            return $redirect->with('open_pay', true);
        }

        return $redirect;
    }

    public function post(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        try {
            $this->service->post($supplierInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['post' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice posted; stock created.');
    }

    public function pay(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0.01'],
            'payment_mode' => ['required', 'in:cash,credit,upi,card,cheque'],
            'cash_given' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'payment_ref' => ['nullable', 'string', 'max:100'],
            'staff_password' => ['required', 'string'],
            'remarks' => ['nullable', 'string'],
        ], [
            'staff_password.required' => 'Staff password is required.',
        ]);

        if (! $request->user()?->verifyStaffPassword($data['staff_password'])) {
            return back()
                ->withInput($request->except('staff_password'))
                ->withErrors(['staff_password' => 'Invalid Staff Password.']);
        }

        try {
            $this->service->pay($supplierInvoice, $data);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        // Stay on the paid bill so status pills show Paid, then open the print overlay.
        // Close / New Invoice on the overlay still starts a fresh draft.
        return redirect()
            ->route('supplier-invoices.edit', $supplierInvoice)
            ->with('status', 'Payment registered.')
            ->with('print_after_pay_id', $supplierInvoice->id);
    }

    public function cancel(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        try {
            $this->service->cancel($supplierInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice cancelled.');
    }

    public function discard(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        if ($supplierInvoice->state !== 'draft') {
            return back()->withErrors(['discard' => 'Only draft invoices can be discarded.']);
        }

        // saved_at is set only by the explicit Save action. A saved invoice
        // with zero lines is still saved and must never be deleted by Discard.
        $isNewDraft = $supplierInvoice->saved_at === null;

        if (! $isNewDraft) {
            session()->forget('supplier_invoice_new_id');

            return redirect()->route('supplier-invoices.index')
                ->with('status', 'Changes discarded.');
        }

        try {
            DB::transaction(function () use ($supplierInvoice): void {
                $this->service->removeStockForInvoice($supplierInvoice->fresh('lines') ?? $supplierInvoice);
                $supplierInvoice->lines()->delete();
                $supplierInvoice->delete();
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['discard' => $e->getMessage()]);
        }

        session()->forget('supplier_invoice_new_id');

        return redirect()->route('supplier-invoices.index')->with('status', 'Draft invoice discarded.');
    }

    protected function markSaved(SupplierInvoice $supplierInvoice): void
    {
        if ($supplierInvoice->saved_at === null) {
            $supplierInvoice->forceFill(['saved_at' => now()])->saveQuietly();

            AuditLogger::record([
                'event' => 'updated',
                'module' => $supplierInvoice->auditModule(),
                'invoice_number' => $supplierInvoice->auditInvoiceNumber(),
                'auditable_type' => $supplierInvoice->getMorphClass(),
                'auditable_id' => $supplierInvoice->getKey(),
                'old_values' => ['saved_at' => null],
                'new_values' => ['saved_at' => optional($supplierInvoice->saved_at)->toDateTimeString()],
            ]);
        }
    }

    public function groupDiscount(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        $data = $request->validate([
            'group_id' => ['required', 'exists:pharmacy_groups,id'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $this->service->applyGroupDiscount(
                $supplierInvoice,
                (int) $data['group_id'],
                (float) $data['discount_percent']
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['group_discount' => $e->getMessage()]);
        }

        return back()->with('status', 'Group discount applied.');
    }

    public function downloadQr(SupplierInvoice $supplierInvoice, int $line): View
    {
        $lineModel = $supplierInvoice->lines()
            ->with(['medicine', 'potency', 'packing', 'company'])
            ->findOrFail($line);

        // Older / incomplete lines may lack UID; generate before download so scan works.
        if (! filled($lineModel->line_uid)) {
            $lineModel->line_uid = (string) Str::uuid();
            $lineModel->qr_payload = 'SUPPLIER:'.$lineModel->line_uid;
            $lineModel->save();
        } elseif (! filled($lineModel->qr_payload) || $lineModel->qr_payload === '{}') {
            $lineModel->qr_payload = 'SUPPLIER:'.$lineModel->line_uid;
            $lineModel->save();
        }

        $payload = $lineModel->qr_payload ?: ('SUPPLIER:'.$lineModel->line_uid);

        return view('pharmacy.supplier-invoices.qr-label', [
            'invoice' => $supplierInvoice,
            'line' => $lineModel,
            'payload' => $payload,
        ]);
    }

    /**
     * Open Search wizard: filter supplier invoices by supplier / date range.
     */
    public function openSearch(Request $request): View
    {
        $filters = $request->validate([
            'pharmacy_supplier_id' => ['nullable', 'exists:pharmacy_suppliers,id'],
            'type' => ['nullable', 'in:supplier'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'from' => ['nullable', 'integer', 'exists:supplier_invoices,id'],
            'search' => ['nullable'],
        ]);

        $runSearch = $request->has('search');
        $invoices = collect();

        if ($runSearch) {
            $invoices = SupplierInvoice::query()
                ->with('supplier')
                ->when(
                    ! empty($filters['pharmacy_supplier_id']),
                    fn ($query) => $query->where('pharmacy_supplier_id', (int) $filters['pharmacy_supplier_id'])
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

        $fromInvoice = ! empty($filters['from'])
            ? SupplierInvoice::query()->find((int) $filters['from'])
            : null;

        // Opened from the invoice form: default the supplier filter to the supplier
        // currently selected there so searches start on the same supplier.
        if ($fromInvoice && ! $request->has('pharmacy_supplier_id')) {
            $filters['pharmacy_supplier_id'] = $fromInvoice->pharmacy_supplier_id;
        }

        return view('pharmacy.supplier-invoices.open-search', [
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'filters' => [
                'pharmacy_supplier_id' => $filters['pharmacy_supplier_id'] ?? null,
                'type' => $filters['type'] ?? 'supplier',
                'date_from' => $filters['date_from'] ?? now()->toDateString(),
                'date_to' => $filters['date_to'] ?? now()->toDateString(),
                'from' => $filters['from'] ?? null,
            ],
            'invoices' => $invoices,
            'runSearch' => $runSearch,
            'fromInvoice' => $fromInvoice,
        ]);
    }

    /**
     * Previous supplier bills for the selected supplier (to copy lines).
     */
    public function previousOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'invoices' => $this->previousInvoicesForSupplier(
                (int) $data['pharmacy_supplier_id'],
                isset($data['exclude_id']) ? (int) $data['exclude_id'] : null
            )->map(fn (SupplierInvoice $invoice) => $this->previousInvoiceOption($invoice))->values(),
        ]);
    }

    /**
     * Line payload from a previous bill to refill the draft form.
     */
    public function copyLines(SupplierInvoice $supplierInvoice): JsonResponse
    {
        $supplierInvoice->load('lines');

        return response()->json([
            'invoice' => [
                'id' => $supplierInvoice->id,
                'number' => $supplierInvoice->displayNumber(),
                'pharmacy_supplier_id' => $supplierInvoice->pharmacy_supplier_id,
            ],
            'lines' => $this->lineCopyPayload($supplierInvoice),
        ]);
    }

    /**
     * Persist all lines from a source bill onto the current draft (Open Search → Add All).
     */
    public function addLinesFrom(SupplierInvoice $supplierInvoice, SupplierInvoice $source): RedirectResponse
    {
        if ($supplierInvoice->state === 'cancelled') {
            return redirect()
                ->route('supplier-invoices.edit', $supplierInvoice)
                ->withErrors(['lines' => 'Cancelled invoices cannot be edited.']);
        }

        if ($supplierInvoice->id === $source->id) {
            return redirect()
                ->route('supplier-invoices.edit', $supplierInvoice)
                ->withErrors(['lines' => 'Choose a different invoice to copy lines from.']);
        }

        $source->load('lines');
        $lines = $this->lineCopyPayload($source);
        if ($lines === []) {
            return redirect()
                ->route('supplier-invoices.edit', $supplierInvoice)
                ->withErrors(['lines' => 'That bill has no lines to copy.']);
        }

        $previousUids = $supplierInvoice->lines()->pluck('line_uid')->filter()->values();

        $headerUpdates = [
            'previous_invoice' => $source->displayNumber(),
        ];
        if (! $supplierInvoice->pharmacy_supplier_id && $source->pharmacy_supplier_id) {
            $headerUpdates['pharmacy_supplier_id'] = $source->pharmacy_supplier_id;
            if (! $supplierInvoice->address && $source->address) {
                $headerUpdates['address'] = $source->address;
            }
        }

        // All-or-nothing: the draft's existing lines are deleted before the copy,
        // so a failure mid-copy must not leave the draft empty.
        DB::transaction(function () use ($supplierInvoice, $headerUpdates, $lines, $previousUids): void {
            $supplierInvoice->update($headerUpdates);
            $supplierInvoice->lines()->delete();
            $this->syncLines($supplierInvoice, $lines);
            $this->service->recalculate($supplierInvoice->fresh());
            $this->service->syncStockFromInvoice($supplierInvoice->fresh('lines'));

            $keptUids = $supplierInvoice->lines()->pluck('line_uid')->filter();
            $this->service->removeOrphanStock($previousUids->diff($keptUids));
        });

        return redirect()
            ->route('supplier-invoices.edit', $supplierInvoice)
            ->with('status', 'Invoice lines added from '.$source->displayNumber().'.');
    }

    private function form(SupplierInvoice $invoice): View
    {
        $supplierId = (int) (old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id) ?: 0);

        $medicines = PharmacyMasterOptions::purchasableMedicines();
        if ($invoice->exists) {
            $selectedIds = $invoice->lines()
                ->whereNotNull('medicine_id')
                ->pluck('medicine_id')
                ->unique()
                ->filter()
                ->values();
            $missingIds = $selectedIds->diff($medicines->pluck('id'));
            if ($missingIds->isNotEmpty()) {
                $extra = PharmacyMedicine::query()
                    ->whereIn('id', $missingIds)
                    ->get(['id', 'name', 'can_be_purchased', 'pharmacy_group_id']);
                $medicines = $medicines->concat($extra)->unique('id')->sortBy('name')->values();
            }
        }

        return view('pharmacy.supplier-invoices.form', [
            'isNewInvoice' => $invoice->exists && $invoice->created_at && $invoice->created_at->gt(now()->subMinutes(10)),
            'invoice' => $invoice,
            'suppliers' => PharmacyMasterOptions::suppliers(),
            // Master → supplier invoice lines (Product, Potency, Pack, Company, Group, Rack).
            'medicines' => $medicines,
            'potencies' => PharmacyMasterOptions::potencies(),
            'packings' => PharmacyMasterOptions::packings(),
            'companies' => PharmacyMasterOptions::companies(),
            'groups' => PharmacyMasterOptions::groups(),
            'racks' => PharmacyMasterOptions::racks(),
            // Group master → Group Link / Potency Link rows for SI autofill of Group, Tax, HSN.
            ...$this->groupWiseLinks->formPayload(),
            'previousInvoices' => $supplierId > 0
                ? $this->previousInvoicesForSupplier($supplierId, $invoice->id)
                : collect(),
            'purchaseOrders' => $this->purchaseOrdersForSupplier(
                $supplierId > 0 ? $supplierId : null
            ),
        ]);
    }

    /**
     * Purchase orders for PO Number list-out (supplier's POs first, then other open POs).
     *
     * @return Collection<int, PurchaseOrder>
     */
    private function purchaseOrdersForSupplier(?int $supplierId): Collection
    {
        return PurchaseOrder::query()
            ->with('supplier')
            ->whereIn('state', ['draft', 'order', 'purchased'])
            ->when(
                $supplierId,
                fn ($query) => $query->orderByRaw(
                    'case when pharmacy_supplier_id = ? then 0 else 1 end',
                    [$supplierId]
                )
            )
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    /**
     * @return Collection<int, SupplierInvoice>
     */
    private function previousInvoicesForSupplier(int $supplierId, ?int $excludeId = null): Collection
    {
        return SupplierInvoice::query()
            ->where('pharmacy_supplier_id', $supplierId)
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->where('state', '!=', 'cancelled')
            ->whereHas('lines')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    /**
     * @return array{id: int, number: string, label: string}
     */
    private function previousInvoiceOption(SupplierInvoice $invoice): array
    {
        $date = optional($invoice->invoice_date)->format('d/m/Y') ?: '—';

        return [
            'id' => $invoice->id,
            'number' => $invoice->displayNumber(),
            'label' => sprintf(
                '%s · %s · ₹%s',
                $invoice->displayNumber(),
                $date,
                number_format((float) $invoice->total, 2)
            ),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lineCopyPayload(SupplierInvoice $invoice): array
    {
        return $invoice->lines->map(fn ($line) => [
            'medicine_id' => $line->medicine_id,
            'potency_id' => $line->potency_id,
            'company_id' => $line->company_id,
            'packing_id' => $line->packing_id,
            'group_id' => $line->group_id,
            'rack_id' => $line->rack_id,
            'batch' => $line->batch,
            'mfd' => null,
            'exp' => null,
            'mrp' => $line->mrp,
            'ordered_qty' => $line->ordered_qty ?: $line->received_qty ?: $line->qty,
            'received_qty' => $line->received_qty ?: $line->qty,
            'free_qty' => $line->free_qty,
            'discount_percent' => $line->discount_percent,
            'u_price' => $line->u_price,
            'tax_percent' => $line->tax_percent,
            'grand_total' => $line->grand_total,
            'hsn' => $line->hsn,
            // Fresh stock identity for the draft — do not reuse source line_uid.
            'line_uid' => (string) Str::uuid(),
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedHeader(Request $request): array
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'supplier_invoice_no' => ['required', 'string', 'max:100'],
            // Free-typed PO reference is allowed (FTC-210); known names still link / copy lines.
            'po_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0'],
            'previous_invoice' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'bill_discount' => ['nullable', 'numeric', 'min:0'],
            'validated_by' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string'],
        ], [
            'pharmacy_supplier_id.required' => 'Supplier is required.',
            'pharmacy_supplier_id.exists' => 'Select a valid supplier.',
            'supplier_invoice_no.required' => 'Invoice No is required.',
        ]);

        return $data;
    }

    /**
     * Non-blank lines must include product, potency, company, pack, group, MRP, received qty.
     * Master names alone are enough when the related master was deleted (FTC-202).
     *
     * @param  array<string, array<string, string|null>>  $previousNameSnapshots
     * @return array<int, array<string, mixed>>
     */
    private function validatedLines(Request $request, array $previousNameSnapshots = []): array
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
            $line['mfd'] = $this->normalizeMonthYearString($line['mfd'] ?? null);
            $line['exp'] = $this->normalizeExpiryDate($line['exp'] ?? null);
            $lines[$index] = $line;
        }

        if ($lines === []) {
            throw ValidationException::withMessages([
                'lines.0.medicine_id' => 'Product is required.',
                'lines.0.potency_id' => 'Potency is required.',
                'lines.0.company_id' => 'Company is required.',
                'lines.0.packing_id' => 'Pack is required.',
            ]);
        }

        // Drop stale master ids (deleted after the form was opened) so users get
        // clear required errors instead of a cryptic "selected ... is invalid".
        $lines = $this->clearMissingLineMasterIds($lines);
        // Restore denormalized labels before validation when FKs were cleared.
        $lines = $this->mergePreservedMasterNames($lines, $previousNameSnapshots);
        // Group wise linking: fill Group / Tax / HSN from Group Link when the form did not.
        $lines = $this->applyGroupWiseLinkDefaults($lines);

        // Same required masters as customer invoice lines (IDs, not typed names alone).
        return validator(
            ['lines' => $lines],
            [
                'lines' => ['array'],
                'lines.*.medicine_id' => ['required', 'exists:pharmacy_medicines,id'],
                'lines.*.potency_id' => ['required', 'exists:pharmacy_potencies,id'],
                'lines.*.company_id' => ['required', 'exists:pharmacy_companies,id'],
                'lines.*.packing_id' => ['required', 'exists:pharmacy_packings,id'],
                'lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
                'lines.*.mrp' => ['required', 'numeric', 'gt:0'],
                'lines.*.received_qty' => ['required', 'numeric', 'gt:0'],
                'lines.*.medicine_name' => ['nullable', 'string', 'max:255'],
                'lines.*.potency_name' => ['nullable', 'string', 'max:255'],
                'lines.*.company_name' => ['nullable', 'string', 'max:255'],
                'lines.*.packing_name' => ['nullable', 'string', 'max:255'],
                'lines.*.group_name' => ['nullable', 'string', 'max:255'],
                'lines.*.rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
                'lines.*.rack_name' => ['nullable', 'string', 'max:255'],
                'lines.*.line_uid' => ['nullable', 'string', 'max:64'],
                'lines.*.batch' => ['nullable', 'string', 'max:100'],
                'lines.*.mfd' => ['nullable', 'string', 'max:20', 'regex:/^\d{2}\/\d{4}$/'],
                'lines.*.exp' => ['nullable', 'date'],
                'lines.*.ordered_qty' => ['nullable', 'numeric', 'min:0'],
                'lines.*.free_qty' => ['nullable', 'numeric', 'min:0'],
                'lines.*.u_price' => ['nullable', 'numeric', 'min:0'],
                'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'lines.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
                'lines.*.hsn' => ['nullable', 'string', 'max:50'],
            ],
            [
                'lines.*.medicine_id.required' => 'Product is required.',
                'lines.*.potency_id.required' => 'Potency is required.',
                'lines.*.company_id.required' => 'Company is required.',
                'lines.*.packing_id.required' => 'Pack is required.',
                'lines.*.mrp.required' => 'MRP is required.',
                'lines.*.mrp.gt' => 'MRP must be greater than zero.',
                'lines.*.received_qty.required' => 'Received qty is required.',
                'lines.*.received_qty.gt' => 'Received qty must be greater than zero.',
            ]
        )->validate()['lines'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function applyGroupWiseLinkDefaults(array $lines): array
    {
        foreach ($lines as $index => $line) {
            $medicineId = filled($line['medicine_id'] ?? null) ? (int) $line['medicine_id'] : null;
            if (! $medicineId) {
                continue;
            }

            // Do not invent masters from Product alone — resolve only from entered line values
            // (same as Customer Invoice: Group/Tax/HSN after Group Link combination match).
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
    private function clearMissingLineMasterIds(array $lines): array
    {
        $masterTables = [
            'medicine_id' => 'pharmacy_medicines',
            'potency_id' => 'pharmacy_potencies',
            'company_id' => 'pharmacy_companies',
            'packing_id' => 'pharmacy_packings',
            'group_id' => 'pharmacy_groups',
            'rack_id' => 'pharmacy_racks',
        ];

        foreach ($lines as $index => $line) {
            foreach ($masterTables as $field => $table) {
                $value = $line[$field] ?? null;
                if (! filled($value)) {
                    continue;
                }
                if (! DB::table($table)->where('id', $value)->exists()) {
                    $lines[$index][$field] = null;
                }
            }
        }

        return $lines;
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

    /**
     * Truly empty template rows are skipped. Rows with qty/MRP/masters but no product
     * are NOT blank — validation must report the missing product instead of wiping them
     * (same blank-line rules as customer invoice).
     *
     * @param  array<string, mixed>  $line
     */
    private function isBlankLine(array $line): bool
    {
        if (! empty($line['medicine_id'])) {
            return false;
        }

        $received = (float) ($line['received_qty'] ?? $line['qty'] ?? 0);
        $mrp = (float) ($line['mrp'] ?? 0);
        $ordered = (float) ($line['ordered_qty'] ?? 0);
        $hasMasters = ! empty($line['potency_id'])
            || ! empty($line['company_id'])
            || ! empty($line['packing_id'])
            || ! empty($line['group_id'])
            || ! empty($line['rack_id'])
            || filled($line['batch'] ?? null);

        return $received <= 0 && $mrp <= 0 && $ordered <= 0 && ! $hasMasters;
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    private function lineMasterNameSnapshots(SupplierInvoice $invoice): array
    {
        $snapshots = [];
        foreach ($invoice->lines()->get() as $line) {
            $uid = (string) ($line->line_uid ?? '');
            if ($uid === '') {
                continue;
            }
            $snapshots[$uid] = [
                'medicine_name' => $line->medicine_name,
                'potency_name' => $line->potency_name,
                'packing_name' => $line->packing_name,
                'company_name' => $line->company_name,
                'group_name' => $line->group_name,
                'rack_name' => $line->rack_name,
            ];
        }

        return $snapshots;
    }

    /**
     * Keep stored master labels when the form posts empty names after a master delete.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, array<string, string|null>>  $previousSnapshots
     * @return array<int, array<string, mixed>>
     */
    private function mergePreservedMasterNames(array $lines, array $previousSnapshots): array
    {
        if ($previousSnapshots === []) {
            return $lines;
        }

        $nameFields = [
            'medicine_name',
            'potency_name',
            'packing_name',
            'company_name',
            'group_name',
            'rack_name',
        ];

        foreach ($lines as $index => $line) {
            $uid = filled($line['line_uid'] ?? null) ? (string) $line['line_uid'] : '';
            $previous = $uid !== '' ? ($previousSnapshots[$uid] ?? null) : null;
            if (! is_array($previous)) {
                continue;
            }
            foreach ($nameFields as $field) {
                if (! filled($line[$field] ?? null) && filled($previous[$field] ?? null)) {
                    $lines[$index][$field] = $previous[$field];
                }
            }
        }

        return $lines;
    }

    /**
     * Resolve / keep denormalized master labels so SI grid stays readable after master delete.
     *
     * @param  array<string, mixed>  $line
     * @return array{medicine_name:?string,potency_name:?string,packing_name:?string,company_name:?string,group_name:?string,rack_name:?string}
     */
    private function resolveLineMasterNames(array $line): array
    {
        $map = [
            'medicine_name' => ['id' => 'medicine_id', 'model' => PharmacyMedicine::class],
            'potency_name' => ['id' => 'potency_id', 'model' => PharmacyPotency::class],
            'packing_name' => ['id' => 'packing_id', 'model' => PharmacyPacking::class],
            'company_name' => ['id' => 'company_id', 'model' => PharmacyCompany::class],
            'group_name' => ['id' => 'group_id', 'model' => PharmacyGroup::class],
            'rack_name' => ['id' => 'rack_id', 'model' => PharmacyRack::class],
        ];

        $names = [];
        foreach ($map as $nameField => $meta) {
            $id = filled($line[$meta['id']] ?? null) ? (int) $line[$meta['id']] : null;
            if ($id) {
                $live = $meta['model']::query()->whereKey($id)->value('name');
                $names[$nameField] = filled($live)
                    ? (string) $live
                    : (filled($line[$nameField] ?? null) ? (string) $line[$nameField] : null);
            } else {
                $names[$nameField] = filled($line[$nameField] ?? null) ? (string) $line[$nameField] : null;
            }
        }

        return $names;
    }

    /**
     * @return non-empty-string|null
     */
    private function safeInternalRedirect(mixed $target): ?string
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
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function syncLines(SupplierInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if ($this->isBlankLine($line)) {
                continue;
            }

            $receivedQty = (float) ($line['received_qty'] ?? $line['qty'] ?? 0);
            $lineUid = filled($line['line_uid'] ?? null)
                ? (string) $line['line_uid']
                : (string) Str::uuid();
            $names = $this->resolveLineMasterNames($line);

            $invoice->lines()->create([
                'medicine_id' => $line['medicine_id'] ?? null,
                'medicine_name' => $names['medicine_name'],
                'potency_id' => $line['potency_id'] ?? null,
                'potency_name' => $names['potency_name'],
                'packing_id' => $line['packing_id'] ?? null,
                'packing_name' => $names['packing_name'],
                'company_id' => $line['company_id'] ?? null,
                'company_name' => $names['company_name'],
                'group_id' => $line['group_id'] ?? null,
                'group_name' => $names['group_name'],
                'rack_id' => $line['rack_id'] ?? null,
                'rack_name' => $names['rack_name'],
                'batch' => $line['batch'] ?? null,
                // Copied lines arrive as MM/YYYY; the exp column is a date, so normalise
                // both here to keep every caller (form, Add All Invoice Line) valid.
                'mfd' => $this->normalizeMonthYearString($line['mfd'] ?? null),
                'exp' => $this->normalizeExpiryDate($line['exp'] ?? null),
                'mrp' => $line['mrp'] ?? 0,
                'ordered_qty' => $line['ordered_qty'] ?? 0,
                'received_qty' => $receivedQty,
                'free_qty' => $line['free_qty'] ?? 0,
                'qty' => $receivedQty,
                'u_price' => $line['u_price'] ?? ($line['mrp'] ?? 0),
                'discount_percent' => $line['discount_percent'] ?? 0,
                'tax_percent' => $line['tax_percent'] ?? 0,
                'hsn' => $line['hsn'] ?? null,
                'line_uid' => $lineUid,
                'qr_payload' => 'SUPPLIER:'.$lineUid,
            ]);
        }
    }
}
