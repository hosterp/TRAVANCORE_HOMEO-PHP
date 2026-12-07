<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoiceLine;
use App\Support\DbCompat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PurchaseSalesDetailsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $requestedTab = (string) ($filters['tab'] ?? 'purchase');
        $tab = in_array($requestedTab, ['purchase', 'sales'], true) ? $requestedTab : 'purchase';
        $search = $request->boolean('search') || $request->has('search');

        $purchaseRows = collect();
        $salesRows = collect();
        $purchaseQtyTotal = 0.0;
        $salesQtyTotal = 0.0;

        if ($search) {
            $purchaseRows = $this->purchaseRows($filters);
            $purchaseStockIds = $purchaseRows
                ->pluck('stock_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
            $salesRows = $this->salesRows($filters, $purchaseStockIds);
            $purchaseQtyTotal = round((float) $purchaseRows->sum('qty'), 2);
            $salesQtyTotal = round((float) $salesRows->sum('qty'), 2);
        }

        return view('pharmacy.stock.purchase-sales-details', [
            'filters' => $filters,
            'tab' => $tab,
            'search' => $search,
            'purchaseRows' => $purchaseRows,
            'salesRows' => $salesRows,
            'purchaseQtyTotal' => $purchaseQtyTotal,
            'salesQtyTotal' => $salesQtyTotal,
            ...$this->masterOptions(),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.stock.purchase-sales-form', [
            'filters' => [],
            ...$this->masterOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'tab' => ['nullable', 'in:purchase,sales'],
            'pharmacy_supplier_id' => ['nullable'],
            'medicine_id' => ['nullable'],
            'company_id' => ['nullable'],
            'potency_id' => ['nullable'],
            'packing_id' => ['nullable'],
            'group_id' => ['nullable'],
            'batch' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'delivery_date_from' => ['nullable', 'string', 'max:20'],
            'delivery_date_to' => ['nullable', 'string', 'max:20'],
        ]);

        foreach (['date_from', 'date_to', 'delivery_date_from', 'delivery_date_to'] as $dateKey) {
            $data[$dateKey] = $this->parseFlexibleDate($data[$dateKey] ?? null);
        }

        $data['pharmacy_supplier_id'] = $this->resolveMasterId(
            $data['pharmacy_supplier_id'] ?? null,
            PharmacySupplier::class
        );
        $data['medicine_id'] = $this->resolveMasterId($data['medicine_id'] ?? null, PharmacyMedicine::class);
        $data['company_id'] = $this->resolveMasterId($data['company_id'] ?? null, PharmacyCompany::class);
        $data['potency_id'] = $this->resolveMasterId($data['potency_id'] ?? null, PharmacyPotency::class);
        $data['packing_id'] = $this->resolveMasterId($data['packing_id'] ?? null, PharmacyPacking::class);
        $data['group_id'] = $this->resolveMasterId($data['group_id'] ?? null, PharmacyGroup::class);

        return $data;
    }

    private function parseFlexibleDate(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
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

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  class-string  $modelClass
     */
    private function resolveMasterId(mixed $value, string $modelClass): ?int
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw)) {
            $id = (int) $raw;

            return $modelClass::query()->whereKey($id)->exists() ? $id : null;
        }

        $match = $modelClass::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($raw)])
            ->value('id');

        return $match ? (int) $match : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function purchaseRows(array $filters): Collection
    {
        $lines = SupplierInvoiceLine::query()
            ->with([
                'invoice.supplier',
                'medicine',
                'potency',
                'packing',
                'group',
                'company',
            ])
            ->whereHas('invoice', function (Builder $invoice) use ($filters): void {
                $invoice->whereNotIn('state', ['cancelled', 'draft'])
                    ->when(
                        ! empty($filters['pharmacy_supplier_id']),
                        fn (Builder $q) => $q->where('pharmacy_supplier_id', $filters['pharmacy_supplier_id'])
                    )
                    ->when(
                        ! empty($filters['date_from']),
                        fn (Builder $q) => $q->whereDate('invoice_date', '>=', $filters['date_from'])
                    )
                    ->when(
                        ! empty($filters['date_to']),
                        fn (Builder $q) => $q->whereDate('invoice_date', '<=', $filters['date_to'])
                    )
                    ->when(
                        ! empty($filters['delivery_date_from']),
                        fn (Builder $q) => $q->whereDate('delivery_date', '>=', $filters['delivery_date_from'])
                    )
                    ->when(
                        ! empty($filters['delivery_date_to']),
                        fn (Builder $q) => $q->whereDate('delivery_date', '<=', $filters['delivery_date_to'])
                    );
            })
            ->when(! empty($filters['medicine_id']), fn (Builder $q) => $q->where('medicine_id', $filters['medicine_id']))
            ->when(! empty($filters['company_id']), fn (Builder $q) => $q->where('company_id', $filters['company_id']))
            ->when(! empty($filters['potency_id']), fn (Builder $q) => $q->where('potency_id', $filters['potency_id']))
            ->when(! empty($filters['packing_id']), fn (Builder $q) => $q->where('packing_id', $filters['packing_id']))
            ->when(! empty($filters['group_id']), fn (Builder $q) => $q->where('group_id', $filters['group_id']))
            ->when(
                ! empty($filters['batch']),
                function (Builder $q) use ($filters): void {
                    DbCompat::whereLike($q, 'batch', '%'.$filters['batch'].'%');
                }
            )
            ->whereNotNull('medicine_id')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $stocksByUid = EntryStock::query()
            ->whereIn('line_uid', $lines->pluck('line_uid')->filter()->unique()->values())
            ->get()
            ->keyBy('line_uid');

        return $lines->map(function (SupplierInvoiceLine $line) use ($stocksByUid): array {
            $invoice = $line->invoice;
            $stock = filled($line->line_uid) ? $stocksByUid->get($line->line_uid) : null;
            $qty = (float) ($line->received_qty ?: $line->qty ?: $line->ordered_qty ?: 0);

            return [
                'stock_id' => $stock?->id,
                'date' => optional($invoice?->invoice_date)->format('d/m/Y') ?: '—',
                'invoice_no' => $invoice?->displayNumber() ?: '—',
                'partner' => $invoice?->supplier?->name ?: '—',
                'product' => $line->medicine?->name ?: '—',
                'batch' => $line->batch ?: '—',
                'potency' => $line->potency?->name ?: '—',
                'packing' => $line->packing?->name ?: '—',
                'group' => $line->group?->name ?: '—',
                'company' => $line->company?->name ?: '—',
                'qty' => $qty,
                'stock' => (float) ($stock?->stock ?? 0),
                'delivery_date' => optional($invoice?->delivery_date)->format('d/m/Y') ?: '',
                'open_url' => $invoice
                    ? $this->invoiceOpenUrl(
                        'supplier-invoices.edit',
                        $invoice,
                        $line->id,
                        $stock?->id,
                        $line->line_uid
                    )
                    : null,
            ];
        })->values();
    }

    /**
     * Sales of the same entry-stock IDs listed under Purchase Details for this search.
     * Falls back to product/date filters when the purchase side has no stock IDs yet.
     *
     * @param  array<string, mixed>  $filters
     * @param  Collection<int, int>  $purchaseStockIds
     * @return Collection<int, array<string, mixed>>
     */
    private function salesRows(array $filters, Collection $purchaseStockIds): Collection
    {
        $lines = CustomerInvoiceLine::query()
            ->with([
                'invoice.customer',
                'medicine',
                'potency',
                'packing',
                'group',
                'company',
                'entryStock',
            ])
            ->whereHas('invoice', function (Builder $invoice) use ($filters): void {
                $invoice->where('is_holding_invoice', false)
                    ->where('is_packing_invoice', false)
                    ->where('is_quotation_invoice', false)
                    ->where('is_credit_note', false)
                    ->where('is_debit_note', false)
                    ->whereNotIn('state', ['cancelled', 'draft'])
                    ->when(
                        ! empty($filters['date_from']),
                        fn (Builder $q) => $q->whereDate('invoice_date', '>=', $filters['date_from'])
                    )
                    ->when(
                        ! empty($filters['date_to']),
                        fn (Builder $q) => $q->whereDate('invoice_date', '<=', $filters['date_to'])
                    );
            })
            ->when(
                $purchaseStockIds->isNotEmpty(),
                // Same stock ID as purchase rows (e.g. stock 11 sold on a customer bill).
                fn (Builder $q) => $q->whereIn('entry_stock_id', $purchaseStockIds->all()),
                function (Builder $q) use ($filters): void {
                    $q->when(! empty($filters['medicine_id']), fn (Builder $inner) => $inner->where('medicine_id', $filters['medicine_id']))
                        ->when(! empty($filters['company_id']), fn (Builder $inner) => $inner->where('company_id', $filters['company_id']))
                        ->when(! empty($filters['potency_id']), fn (Builder $inner) => $inner->where('potency_id', $filters['potency_id']))
                        ->when(! empty($filters['packing_id']), fn (Builder $inner) => $inner->where('packing_id', $filters['packing_id']))
                        ->when(! empty($filters['group_id']), fn (Builder $inner) => $inner->where('group_id', $filters['group_id']))
                        ->when(
                            ! empty($filters['batch']),
                            function (Builder $inner) use ($filters): void {
                                DbCompat::whereLike($inner, 'batch', '%'.$filters['batch'].'%');
                            }
                        );
                }
            )
            ->whereNotNull('medicine_id')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return $lines->map(function (CustomerInvoiceLine $line): array {
            $invoice = $line->invoice;
            $stock = $line->entryStock;
            $qty = (float) ($line->qty ?? 0);

            return [
                'stock_id' => $stock?->id ?: $line->entry_stock_id,
                'date' => optional($invoice?->invoice_date)->format('d/m/Y') ?: '—',
                'invoice_no' => $invoice?->invoice_number ?: ('#'.($invoice?->id ?? '')),
                'partner' => $invoice?->customer?->name ?: '—',
                'product' => $line->medicine?->name ?: '—',
                'batch' => $line->batch ?: '—',
                'potency' => $line->potency?->name ?: '—',
                'packing' => $line->packing?->name ?: '—',
                'group' => $line->group?->name ?: '—',
                'company' => $line->company?->name ?: '—',
                'qty' => $qty,
                'stock' => (float) ($stock?->stock ?? $line->stock_in_hand ?? 0),
                'open_url' => $invoice
                    ? $this->invoiceOpenUrl(
                        'customer-invoices.edit',
                        $invoice,
                        $line->id,
                        $stock?->id ?: $line->entry_stock_id,
                        null
                    )
                    : null,
            ];
        })->values();
    }

    private function invoiceOpenUrl(
        string $routeName,
        object $invoice,
        ?int $lineId,
        int|string|null $stockId,
        ?string $lineUid
    ): string {
        $params = array_filter([
            'highlight_line' => $lineId,
            'highlight_stock' => $stockId ?: null,
            'highlight_uid' => $lineUid ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        return route($routeName, $invoice).($params !== [] ? '?'.http_build_query($params) : '');
    }

    /**
     * @return array{
     *     suppliers: Collection<int, PharmacySupplier>,
     *     medicines: Collection<int, PharmacyMedicine>,
     *     companies: Collection<int, PharmacyCompany>,
     *     potencies: Collection<int, PharmacyPotency>,
     *     packings: Collection<int, PharmacyPacking>,
     *     groups: Collection<int, PharmacyGroup>
     * }
     */
    private function masterOptions(): array
    {
        return [
            'suppliers' => PharmacySupplier::query()->orderBy('name')->get(['id', 'name']),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
