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
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $filters = [
            'supplier' => trim((string) $request->input('supplier', '')),
            'invoice_date' => trim((string) $request->input('invoice_date', '')),
            'number' => trim((string) $request->input('number', '')),
            'balance' => trim((string) $request->input('balance', '')),
            'subtotal' => trim((string) $request->input('subtotal', '')),
            'total' => trim((string) $request->input('total', '')),
            'status' => trim((string) $request->input('status', '')),
        ];

        $query = SupplierInvoice::query()->with('supplier');

        match ($view) {
            // Posted bills awaiting payment (Odoo "Unpaid" / Bills to Pay).
            'unpaid' => $query->where('state', 'posted'),
            'paid' => $query->where('state', 'paid'),
            'cancelled' => $query->where('state', 'cancelled'),
            default => null,
        };

        $this->applyIndexColumnFilters($query, $filters);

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
            'filters' => $filters,
            'windowViews' => [
                'all' => 'All Bills',
                'unpaid' => 'Unpaid Bills',
                'paid' => 'Paid Bills',
                'cancelled' => 'Cancelled Bills',
            ],
        ]);
    }

    /**
     * Heading-wise column search on the supplier invoice tree.
     *
     * @param  Builder<SupplierInvoice>  $query
     * @param  array{supplier:string,invoice_date:string,number:string,balance:string,subtotal:string,total:string,status:string}  $filters
     */
    private function applyIndexColumnFilters(Builder $query, array $filters): void
    {
        if ($filters['supplier'] !== '') {
            $like = '%'.$filters['supplier'].'%';
            $query->whereHas('supplier', fn (Builder $supplier) => $supplier->where('name', 'ilike', $like));
        }

        if ($filters['invoice_date'] !== '') {
            $raw = $filters['invoice_date'];
            $parsed = null;
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
                $parsed = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                $parsed = $raw;
            }

            if ($parsed !== null) {
                $query->whereDate('invoice_date', $parsed);
            } else {
                $query->whereRaw("to_char(invoice_date, 'DD/MM/YYYY') ILIKE ?", ['%'.$raw.'%']);
            }
        }

        if ($filters['number'] !== '') {
            $like = '%'.$filters['number'].'%';
            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('pharmacy_inv_no', 'ilike', $like)
                    ->orWhere('supplier_invoice_no', 'ilike', $like)
                    ->orWhereRaw('CAST(id AS TEXT) ILIKE ?', [$like]);
            });
        }

        foreach (['balance', 'subtotal', 'total'] as $amountField) {
            if ($filters[$amountField] === '') {
                continue;
            }
            $digits = preg_replace('/[^\d.]/', '', $filters[$amountField]) ?? '';
            if ($digits === '') {
                continue;
            }
            $query->whereRaw('CAST('.$amountField.' AS TEXT) ILIKE ?', ['%'.$digits.'%']);
        }

        if ($filters['status'] !== '') {
            $status = strtolower($filters['status']);
            $state = match ($status) {
                'open', 'posted' => 'posted',
                'paid' => 'paid',
                'cancelled', 'canceled' => 'cancelled',
                'draft' => 'draft',
                default => null,
            };
            if ($state !== null) {
                $query->where('state', $state);
            } else {
                $query->where('state', 'ilike', '%'.$filters['status'].'%');
            }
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
        ]);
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
                    $inner->where('supplier_invoice_no', 'ilike', $like)
                        ->orWhere('pharmacy_inv_no', 'ilike', $like)
                        ->orWhere('po_number', 'ilike', $like)
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'ilike', $like))
                        ->orWhereHas('lines.company', fn ($company) => $company->where('name', 'ilike', $like));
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

        // Reflash status only — do not revive the old pay→create print-preview overlay.
        foreach (['status', 'success'] as $flashKey) {
            if (session()->has($flashKey)) {
                $redirect->with($flashKey, session($flashKey));
            }
        }

        return $redirect;
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = SupplierInvoice::query()->create($this->validatedHeader($request) + ['state' => 'draft']);
        $this->syncLines($invoice, $this->validatedLines($request));
        $this->service->recalculate($invoice);
        $this->service->syncStockFromInvoice($invoice->fresh('lines'));

        return redirect()->route('supplier-invoices.edit', $invoice)->with('status', 'Supplier invoice created.');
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

        // HTML preview for debugging / tests: ?html=1
        if (request()->boolean('html') || request()->boolean('noprint')) {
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

        $redirect = redirect()->route('supplier-invoices.edit', $supplierInvoice)->with('status', 'Updated.');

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

        // Stay on the paid bill. No print-preview overlay / Close·New Invoice chrome (FTC-205/206).
        // Users print via Print Invoice (F10) when they want it.
        return redirect()
            ->route('supplier-invoices.edit', $supplierInvoice)
            ->with('status', 'Payment registered.');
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

    public function discard(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        if ($supplierInvoice->state !== 'draft') {
            return back()->withErrors(['discard' => 'Only draft invoices can be discarded.']);
        }

        try {
            $this->service->removeStockForInvoice($supplierInvoice->fresh('lines') ?? $supplierInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['discard' => $e->getMessage()]);
        }

        $supplierInvoice->lines()->delete();
        $supplierInvoice->delete();

        return redirect()->route('supplier-invoices.index')->with('status', 'Draft invoice discarded.');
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

        $supplierInvoice->update($headerUpdates);
        $supplierInvoice->lines()->delete();
        $this->syncLines($supplierInvoice, $lines);
        $this->service->recalculate($supplierInvoice->fresh());
        $this->service->syncStockFromInvoice($supplierInvoice->fresh('lines'));

        $keptUids = $supplierInvoice->lines()->pluck('line_uid')->filter();
        $this->service->removeOrphanStock($previousUids->diff($keptUids));

        return redirect()
            ->route('supplier-invoices.edit', $supplierInvoice)
            ->with('status', 'Invoice lines added from '.$source->displayNumber().'.');
    }

    private function form(SupplierInvoice $invoice): View
    {
        $supplierId = (int) (old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id) ?: 0);

        return view('pharmacy.supplier-invoices.form', [
            'invoice' => $invoice,
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            // Master → supplier invoice lines (Product, Potency, Pack, Company, Group, Rack).
            // Keep medicines already on this invoice even if can_be_purchased was turned off.
            'medicines' => PharmacyMedicine::query()
                ->where(function ($query) use ($invoice) {
                    $query->where('can_be_purchased', true)->orWhereNull('can_be_purchased');
                    if ($invoice->exists) {
                        $selectedIds = $invoice->lines()
                            ->whereNotNull('medicine_id')
                            ->pluck('medicine_id')
                            ->unique()
                            ->filter();
                        if ($selectedIds->isNotEmpty()) {
                            $query->orWhereIn('id', $selectedIds);
                        }
                    }
                })
                ->orderBy('name')
                ->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
            // Group master → Group Link / Potency Link rows for SI autofill of Group, Tax, HSN.
            ...$this->groupWiseLinks->formPayload(),
            'previousInvoices' => $supplierId > 0
                ? $this->previousInvoicesForSupplier($supplierId, $invoice->id)
                : collect(),
            'purchaseOrders' => $this->purchaseOrdersForSupplier(
                $supplierId > 0 ? $supplierId : null,
                old('po_number', $invoice->po_number)
            ),
        ]);
    }

    /**
     * Purchase orders available for the PO Number dropdown (linked to purchase_orders).
     * Prefer the selected supplier's POs first; always include other open POs so the
     * number stays selectable and selecting a PO can sync the supplier.
     *
     * @return Collection<int, PurchaseOrder>
     */
    private function purchaseOrdersForSupplier(?int $supplierId, ?string $selectedName = null): Collection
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
            'mfd' => $line->mfd,
            'exp' => optional($line->exp)->format('m/Y'),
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
        return $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'supplier_invoice_no' => ['required', 'string', 'max:100'],
            'po_number' => ['nullable', 'string', 'max:100', 'exists:purchase_orders,name'],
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
            'po_number.exists' => 'Select a valid purchase order.',
        ]);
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
            return [];
        }

        // Drop stale master ids (deleted after the form was opened) so users get
        // "Group is required" instead of a cryptic "selected ... is invalid".
        $lines = $this->clearMissingLineMasterIds($lines);
        // Restore denormalized labels before validation when FKs were cleared.
        $lines = $this->mergePreservedMasterNames($lines, $previousNameSnapshots);
        // Group wise linking: fill Group / Tax / HSN from Group Link when the form did not.
        $lines = $this->applyGroupWiseLinkDefaults($lines);

        return validator(
            ['lines' => $lines],
            [
                'lines' => ['array'],
                'lines.*.medicine_id' => ['required_without:lines.*.medicine_name', 'nullable', 'exists:pharmacy_medicines,id'],
                'lines.*.medicine_name' => ['required_without:lines.*.medicine_id', 'nullable', 'string', 'max:255'],
                'lines.*.potency_id' => ['required_without:lines.*.potency_name', 'nullable', 'exists:pharmacy_potencies,id'],
                'lines.*.potency_name' => ['required_without:lines.*.potency_id', 'nullable', 'string', 'max:255'],
                'lines.*.company_id' => ['required_without:lines.*.company_name', 'nullable', 'exists:pharmacy_companies,id'],
                'lines.*.company_name' => ['required_without:lines.*.company_id', 'nullable', 'string', 'max:255'],
                'lines.*.packing_id' => ['required_without:lines.*.packing_name', 'nullable', 'exists:pharmacy_packings,id'],
                'lines.*.packing_name' => ['required_without:lines.*.packing_id', 'nullable', 'string', 'max:255'],
                'lines.*.group_id' => ['required_without:lines.*.group_name', 'nullable', 'exists:pharmacy_groups,id'],
                'lines.*.group_name' => ['required_without:lines.*.group_id', 'nullable', 'string', 'max:255'],
                'lines.*.mrp' => ['required', 'numeric', 'gt:0'],
                'lines.*.received_qty' => ['required', 'numeric', 'gt:0'],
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
                'lines.*.medicine_id.required_without' => 'Product is required.',
                'lines.*.medicine_name.required_without' => 'Product is required.',
                'lines.*.potency_id.required_without' => 'Potency is required.',
                'lines.*.potency_name.required_without' => 'Potency is required.',
                'lines.*.company_id.required_without' => 'Company is required.',
                'lines.*.company_name.required_without' => 'Company is required.',
                'lines.*.packing_id.required_without' => 'Pack is required.',
                'lines.*.packing_name.required_without' => 'Pack is required.',
                'lines.*.group_id.required_without' => 'Group is required.',
                'lines.*.group_name.required_without' => 'Group is required.',
                'lines.*.group_id.exists' => 'Group is required.',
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

            // Seed empty masters from Group Link (product / potency / pack / company / group).
            $seed = $this->groupWiseLinks->seedFromMedicine(
                $medicineId,
                filled($line['group_id'] ?? null) ? (int) $line['group_id'] : null,
            );
            foreach (['group_id', 'potency_id', 'packing_id', 'company_id'] as $field) {
                if (! filled($line[$field] ?? null) && filled($seed[$field] ?? null)) {
                    $lines[$index][$field] = $seed[$field];
                    $line[$field] = $seed[$field];
                }
            }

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
     * are NOT blank — validation must report the missing product instead of wiping them.
     *
     * @param  array<string, mixed>  $line
     */
    private function isBlankLine(array $line): bool
    {
        if (! empty($line['medicine_id']) || filled($line['medicine_name'] ?? null)) {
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
            || filled($line['potency_name'] ?? null)
            || filled($line['company_name'] ?? null)
            || filled($line['packing_name'] ?? null)
            || filled($line['group_name'] ?? null)
            || filled($line['rack_name'] ?? null)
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
                'mfd' => $line['mfd'] ?? null,
                'exp' => $line['exp'] ?? null,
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
