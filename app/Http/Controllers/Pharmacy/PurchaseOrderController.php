<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\SupplierInvoiceLine;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\DbCompat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    public function options(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['nullable', 'exists:pharmacy_suppliers,id'],
        ]);

        $supplierId = isset($data['pharmacy_supplier_id']) ? (int) $data['pharmacy_supplier_id'] : null;

        $orders = PurchaseOrder::query()
            ->with('supplier')
            ->whereIn('state', ['draft', 'order', 'purchased'])
            ->when(
                $supplierId,
                fn ($q) => $q->orderByRaw(
                    'case when pharmacy_supplier_id = ? then 0 else 1 end',
                    [$supplierId]
                )
            )
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (PurchaseOrder $order) => [
                'id' => $order->id,
                'name' => $order->name,
                'pharmacy_supplier_id' => $order->pharmacy_supplier_id,
                'label' => collect([
                    $order->name,
                    $order->state ? ucfirst((string) $order->state) : null,
                    $order->supplier?->name,
                ])->filter()->implode(' · '),
                'url' => route('purchase-orders.show', $order),
            ])
            ->values();

        return response()->json(['orders' => $orders]);
    }

    public function purchaseHistory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $supplier = PharmacySupplier::query()->findOrFail((int) $data['pharmacy_supplier_id']);

        $lines = SupplierInvoiceLine::query()
            ->with([
                'invoice',
                'medicine',
                'potency',
                'company',
                'packing',
                'group',
                'rack',
            ])
            ->whereHas('invoice', function ($query) use ($data) {
                $query->where('pharmacy_supplier_id', (int) $data['pharmacy_supplier_id'])
                    ->where('state', '!=', 'cancelled')
                    ->when(
                        ! empty($data['date_from']),
                        fn ($q) => $q->whereDate('invoice_date', '>=', $data['date_from'])
                    )
                    ->when(
                        ! empty($data['date_to']),
                        fn ($q) => $q->whereDate('invoice_date', '<=', $data['date_to'])
                    );
            })
            ->whereNotNull('medicine_id')
            ->orderByDesc('supplier_invoice_id')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->sortByDesc(fn (SupplierInvoiceLine $line) => optional($line->invoice?->invoice_date)->timestamp ?: 0)
            ->values()
            ->map(function (SupplierInvoiceLine $line) {
                $qty = (float) ($line->received_qty ?: $line->ordered_qty ?: $line->qty ?: 0);

                return [
                    'id' => $line->id,
                    'invoice_date' => optional($line->invoice?->invoice_date)->format('d/m/Y') ?: '—',
                    'bill_no' => $line->invoice?->displayNumber() ?: '—',
                    'medicine' => $line->medicine?->name ?: '—',
                    'potency' => $line->potency?->name ?: '—',
                    'company' => $line->company?->name ?: '—',
                    'packing' => $line->packing?->name ?: '—',
                    'batch' => $line->batch ?: '—',
                    'expiry' => optional($line->exp)->format('m/Y') ?: '—',
                    'rack' => $line->rack?->name ?: '—',
                    'purchased_qty' => number_format($qty, 2, '.', ''),
                    'mrp' => number_format((float) ($line->mrp ?? 0), 2, '.', ''),
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'group' => $line->group?->name ?: '—',
                    'qty' => $qty,
                ];
            })
            ->values();

        return response()->json([
            'supplier' => [
                'id' => $supplier->id,
                'name' => $supplier->name,
            ],
            'lines' => $lines,
        ]);
    }

    public function copyLines(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $purchaseOrder->load([
            'supplier',
            'lines.entryStock',
            'lines.group',
        ]);

        return response()->json([
            'order' => [
                'id' => $purchaseOrder->id,
                'name' => $purchaseOrder->name,
                'pharmacy_supplier_id' => $purchaseOrder->pharmacy_supplier_id,
            ],
            'lines' => $purchaseOrder->lines->map(function (PurchaseOrderLine $line) {
                $stock = $line->entryStock;
                $qty = (float) $line->qty;
                $mrp = (float) ($stock?->mrp ?? 0);
                $taxPercent = (float) ($line->group?->tax ?? $stock?->gst_percent ?? 5);
                $uPrice = (float) ($stock?->unit_price ?? $mrp);

                return [
                    'medicine_id' => $line->medicine_id,
                    'potency_id' => $line->potency_id,
                    'company_id' => $line->company_id,
                    'packing_id' => $line->packing_id,
                    'group_id' => $line->group_id,
                    'rack_id' => $line->rack_id,
                    'batch' => $stock?->batch,
                    'mfd' => null,
                    'exp' => null,
                    'mrp' => $mrp,
                    'ordered_qty' => $qty,
                    'received_qty' => $qty,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'u_price' => $uPrice,
                    'tax_percent' => $taxPercent,
                    'grand_total' => null,
                    'hsn' => $stock?->hsn_code,
                    'line_uid' => (string) Str::uuid(),
                ];
            })->values()->all(),
        ]);
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $orders = PurchaseOrder::query()
            ->with(['supplier', 'company'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like) {
                    DbCompat::whereLike($inner, 'name', $like);
                    DbCompat::orWhereLike($inner, 'state', $like);
                    $inner->orWhereHas('supplier', function ($supplier) use ($like): void {
                        DbCompat::whereLike($supplier, 'name', $like);
                    })->orWhereHas('company', function ($company) use ($like): void {
                        DbCompat::whereLike($company, 'name', $like);
                    });
                });
            })
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('pharmacy.purchase-orders.tree', [
            'orders' => $orders,
            'q' => $q,
        ]);
    }

    public function create(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $tab = $filters['tab'] ?? 'stock';
        $loadStock = $request->boolean('load') || $request->has('load');

        $stocks = collect();
        if ($tab === 'stock' && $loadStock) {
            $stocks = $this->filteredStocks($filters);
        }

        return view('pharmacy.purchase-orders.form', [
            'purchaseOrder' => null,
            'pager' => null,
            'filters' => $this->filterDefaults($filters),
            'tab' => $tab,
            'loadStock' => $loadStock,
            'stocks' => $stocks,
            'orderLines' => collect(),
            ...$this->masterOptions(),
        ]);
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        $ids = PurchaseOrder::query()->orderBy('id')->pluck('id');
        $position = $ids->search($purchaseOrder->id);
        $position = $position === false ? 0 : $position;
        $total = $ids->count();
        $previousId = $position > 0 ? $ids[$position - 1] : null;
        $nextId = $position < $total - 1 ? $ids[$position + 1] : null;

        return view('pharmacy.purchase-orders.form', [
            'purchaseOrder' => $purchaseOrder,
            'pager' => [
                'position' => $position + 1,
                'total' => $total,
                'previous_id' => $previousId,
                'next_id' => $nextId,
            ],
            'filters' => [
                'pharmacy_supplier_id' => $purchaseOrder->pharmacy_supplier_id,
                'company_id' => $purchaseOrder->company_id,
                'medicine_id' => $purchaseOrder->medicine_id,
                'packing_id' => $purchaseOrder->packing_id,
                'potency_id' => $purchaseOrder->potency_id,
                'group_id' => $purchaseOrder->group_id,
                'date_from' => optional($purchaseOrder->date_from)->toDateString(),
                'date_to' => optional($purchaseOrder->date_to)->toDateString(),
            ],
            'tab' => 'orders',
            'loadStock' => false,
            'stocks' => collect(),
            'orderLines' => $purchaseOrder->lines,
            ...$this->masterOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'order_qty' => ['nullable', 'array'],
            'order_qty.*' => ['nullable', 'numeric', 'min:0'],
            'history_lines' => ['nullable', 'array'],
            'history_lines.*.medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'history_lines.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'history_lines.*.company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'history_lines.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'history_lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'history_lines.*.rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
            'history_lines.*.qty' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $selected = collect($data['order_qty'] ?? [])
            ->map(fn ($qty) => (float) $qty)
            ->filter(fn (float $qty) => $qty > 0);

        $historyLines = collect($data['history_lines'] ?? [])
            ->filter(fn (array $line) => ! empty($line['medicine_id']) && (float) ($line['qty'] ?? 0) > 0);

        if ($selected->isEmpty() && $historyLines->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['order_qty' => 'Enter New Order qty, add a product line, or use Previous Purchase History.']);
        }

        $stocks = collect();
        if ($selected->isNotEmpty()) {
            $stocks = EntryStock::query()
                ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack'])
                ->whereIn('id', $selected->keys()->all())
                ->get()
                ->keyBy('id');

            if ($stocks->count() !== $selected->count()) {
                return back()
                    ->withInput()
                    ->withErrors(['order_qty' => 'One or more stock lines are no longer available.']);
            }
        }

        $purchaseOrder = DB::transaction(function () use ($data, $selected, $stocks, $historyLines): PurchaseOrder {
            $purchaseOrder = PurchaseOrder::query()->create([
                'name' => PurchaseOrder::nextName(),
                'pharmacy_supplier_id' => $data['pharmacy_supplier_id'],
                'company_id' => $data['company_id'] ?? null,
                'medicine_id' => $data['medicine_id'] ?? null,
                'packing_id' => $data['packing_id'] ?? null,
                'potency_id' => $data['potency_id'] ?? null,
                'group_id' => $data['group_id'] ?? null,
                'date_from' => $data['date_from'] ?? null,
                'date_to' => $data['date_to'] ?? null,
                'state' => 'order',
            ]);

            foreach ($selected as $stockId => $qty) {
                /** @var EntryStock $stock */
                $stock = $stocks->get($stockId);
                $purchaseOrder->lines()->create([
                    'entry_stock_id' => $stock->id,
                    'medicine_id' => $stock->medicine_id,
                    'potency_id' => $stock->potency_id,
                    'packing_id' => $stock->packing_id,
                    'company_id' => $stock->company_id,
                    'group_id' => $stock->group_id,
                    'rack_id' => $stock->rack_id,
                    'qty' => $qty,
                ]);
            }

            foreach ($historyLines as $line) {
                $purchaseOrder->lines()->create([
                    'medicine_id' => $line['medicine_id'] ?? null,
                    'potency_id' => $line['potency_id'] ?? null,
                    'packing_id' => $line['packing_id'] ?? null,
                    'company_id' => $line['company_id'] ?? null,
                    'group_id' => $line['group_id'] ?? null,
                    'rack_id' => $line['rack_id'] ?? null,
                    'qty' => (float) $line['qty'],
                ]);
            }

            return $purchaseOrder;
        });

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('status', 'Purchase order '.$purchaseOrder->name.' created.');
    }

    public function addLineFromHistory(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_if($purchaseOrder->state === 'purchased', 422, 'Purchased orders cannot be edited.');

        $data = $request->validate([
            'supplier_invoice_line_id' => ['required', 'exists:supplier_invoice_lines,id'],
        ]);

        $source = SupplierInvoiceLine::query()
            ->with(['invoice', 'medicine', 'potency', 'packing', 'company', 'group', 'rack'])
            ->findOrFail((int) $data['supplier_invoice_line_id']);

        abort_unless(
            (int) $source->invoice?->pharmacy_supplier_id === (int) $purchaseOrder->pharmacy_supplier_id,
            422,
            'That history line belongs to a different supplier.'
        );

        $qty = (float) ($source->received_qty ?: $source->ordered_qty ?: $source->qty ?: 0);
        if ($qty <= 0) {
            $qty = 1;
        }

        $line = $purchaseOrder->lines()->create([
            'medicine_id' => $source->medicine_id,
            'potency_id' => $source->potency_id,
            'packing_id' => $source->packing_id,
            'company_id' => $source->company_id,
            'group_id' => $source->group_id,
            'rack_id' => $source->rack_id,
            'qty' => $qty,
        ]);

        $line->load(['medicine', 'potency', 'packing', 'company', 'group', 'rack']);

        return response()->json([
            'line' => $this->linePayload($purchaseOrder, $line),
        ]);
    }

    public function addLine(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_if($purchaseOrder->state === 'purchased', 422, 'Purchased orders cannot be edited.');

        $data = $request->validate([
            'medicine_id' => ['required', 'exists:pharmacy_medicines,id'],
            'potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
        ]);

        $line = $purchaseOrder->lines()->create([
            'medicine_id' => $data['medicine_id'],
            'potency_id' => $data['potency_id'] ?? null,
            'packing_id' => $data['packing_id'] ?? null,
            'company_id' => $data['company_id'] ?? null,
            'group_id' => $data['group_id'] ?? null,
            'rack_id' => $data['rack_id'] ?? null,
            'qty' => (float) $data['qty'],
        ]);

        $line->load(['medicine', 'potency', 'packing', 'company', 'group', 'rack']);

        return response()->json([
            'line' => $this->linePayload($purchaseOrder, $line),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function linePayload(PurchaseOrder $purchaseOrder, PurchaseOrderLine $line): array
    {
        return [
            'id' => $line->id,
            'medicine' => $line->medicine?->name ?: '—',
            'potency' => $line->potency?->name ?: '—',
            'packing' => $line->packing?->name ?: '—',
            'company' => $line->company?->name ?: '—',
            'group' => $line->group?->name ?: '—',
            'rack' => $line->rack?->name ?: '—',
            'qty' => number_format((float) $line->qty, 2, '.', ''),
            'update_url' => route('purchase-orders.lines.update', [$purchaseOrder, $line]),
            'destroy_url' => route('purchase-orders.lines.destroy', [$purchaseOrder, $line]),
        ];
    }

    public function purchase(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if ($purchaseOrder->state === 'purchased') {
            return redirect()->route('purchase-orders.show', $purchaseOrder);
        }

        $purchaseOrder->update(['state' => 'purchased']);

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('status', 'Purchase order marked as purchased.');
    }

    public function updateLine(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderLine $line): RedirectResponse
    {
        abort_unless($line->purchase_order_id === $purchaseOrder->id, 404);
        abort_if($purchaseOrder->state === 'purchased', 422, 'Purchased orders cannot be edited.');

        $data = $request->validate([
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $line->update(['qty' => (float) $data['qty']]);

        return redirect()->route('purchase-orders.show', $purchaseOrder);
    }

    public function destroyLine(PurchaseOrder $purchaseOrder, PurchaseOrderLine $line): RedirectResponse
    {
        abort_unless($line->purchase_order_id === $purchaseOrder->id, 404);
        abort_if($purchaseOrder->state === 'purchased', 422, 'Purchased orders cannot be edited.');

        $line->delete();

        return redirect()->route('purchase-orders.show', $purchaseOrder);
    }

    public function printPdf(PurchaseOrder $purchaseOrder): View|Response
    {
        $purchaseOrder->load([
            'supplier',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        if (request()->boolean('html') || request()->boolean('noprint')) {
            return view('pharmacy.purchase-orders.print', [
                'purchaseOrder' => $purchaseOrder,
                'pdfMode' => false,
            ]);
        }

        $html = view('pharmacy.purchase-orders.print', [
            'purchaseOrder' => $purchaseOrder,
            'pdfMode' => true,
        ])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html, [
                'page_size' => 'A4',
                'orientation' => 'Portrait',
                'margin_top' => '5mm',
                'margin_bottom' => '5mm',
                'margin_left' => '5mm',
                'margin_right' => '5mm',
                'viewport_size' => '794x1123',
            ]);
        } catch (\RuntimeException $e) {
            return response('PDF generation failed: '.$e->getMessage(), 500);
        }

        $filename = 'Purchase Order Report - '.str_replace('/', '_', (string) $purchaseOrder->name).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function printExcel(PurchaseOrder $purchaseOrder): StreamedResponse
    {
        $purchaseOrder->load([
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        $filename = str_replace('/', '-', $purchaseOrder->name).'.csv';

        return response()->streamDownload(function () use ($purchaseOrder): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Medicine', 'Potency', 'Packing', 'Company', 'Group', 'Rack', 'New Order']);
            foreach ($purchaseOrder->lines as $line) {
                fputcsv($handle, [
                    $line->medicine?->name,
                    $line->potency?->name,
                    $line->packing?->name,
                    $line->company?->name,
                    $line->group?->name,
                    $line->rack?->name,
                    number_format((float) $line->qty, 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'pharmacy_supplier_id' => ['nullable', 'exists:pharmacy_suppliers,id'],
            'company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'tab' => ['nullable', 'in:stock,orders'],
            'load' => ['nullable'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function filterDefaults(array $filters): array
    {
        return [
            'pharmacy_supplier_id' => $filters['pharmacy_supplier_id'] ?? null,
            'company_id' => $filters['company_id'] ?? null,
            'medicine_id' => $filters['medicine_id'] ?? null,
            'packing_id' => $filters['packing_id'] ?? null,
            'potency_id' => $filters['potency_id'] ?? null,
            'group_id' => $filters['group_id'] ?? null,
            'date_from' => $filters['date_from'] ?? now()->toDateString(),
            'date_to' => $filters['date_to'] ?? now()->toDateString(),
        ];
    }

    /**
     * Stock Load: only batches received on posted/paid supplier bills for the selected supplier.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, EntryStock>
     */
    private function filteredStocks(array $filters)
    {
        $supplierId = ! empty($filters['pharmacy_supplier_id'])
            ? (int) $filters['pharmacy_supplier_id']
            : null;

        // Supplier is required — without it Stock Load must not leak other vendors' batches.
        if ($supplierId === null) {
            return collect();
        }

        return EntryStock::query()
            ->with(['medicine', 'potency', 'company', 'group', 'packing', 'rack'])
            ->whereIn('line_uid', function ($query) use ($supplierId) {
                $query->select('supplier_invoice_lines.line_uid')
                    ->from('supplier_invoice_lines')
                    ->join(
                        'supplier_invoices',
                        'supplier_invoices.id',
                        '=',
                        'supplier_invoice_lines.supplier_invoice_id'
                    )
                    ->where('supplier_invoices.pharmacy_supplier_id', $supplierId)
                    ->whereIn('supplier_invoices.state', ['posted', 'paid'])
                    ->whereNotNull('supplier_invoice_lines.line_uid')
                    ->where('supplier_invoice_lines.line_uid', '!=', '');
            })
            ->when(! empty($filters['medicine_id']), fn ($q) => $q->where('medicine_id', $filters['medicine_id']))
            ->when(! empty($filters['potency_id']), fn ($q) => $q->where('potency_id', $filters['potency_id']))
            ->when(! empty($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when(! empty($filters['group_id']), fn ($q) => $q->where('group_id', $filters['group_id']))
            ->when(! empty($filters['packing_id']), fn ($q) => $q->where('packing_id', $filters['packing_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('stock_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('stock_date', '<=', $filters['date_to']))
            ->orderBy('medicine_id')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function masterOptions(): array
    {
        return [
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->limit(500)->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
        ];
    }
}
