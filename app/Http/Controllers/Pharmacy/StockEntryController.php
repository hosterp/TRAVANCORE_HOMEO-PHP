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
use App\Services\Pharmacy\OfficeStockService;
use App\Support\Auditing\AuditLogger;
use App\Support\PharmacyOffice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockEntryController extends Controller
{
    public function __construct(private readonly OfficeStockService $officeStock) {}

    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $wizard = $request->boolean('wizard');
        // Invoice Search Stock: expiry checkbox → expired only; otherwise non-expired only.
        $expiryMedicine = $wizard && $request->boolean('expiry_medicine');
        $expiryBucket = $this->normalizeExpiryBucket($request->input('expiry'));
        $expiryFilter = $expiryBucket
            ?? ($wizard ? ($expiryMedicine ? 'expired' : 'active') : null);

        $user = $request->user();
        $accessibleOffices = PharmacyOffice::accessibleFor($user);
        $officeKey = (string) $request->input('office', PharmacyOffice::userOfficeKey($user));
        if (! $accessibleOffices->firstWhere('key', $officeKey)) {
            $officeKey = PharmacyOffice::userOfficeKey($user);
        }
        $showAllOffices = PharmacyOffice::userIsMain($user)
            && ($request->input('office') === 'all' || $request->boolean('all_offices'));

        if ($showAllOffices && ! $wizard) {
            $combined = $this->officeStock->stocksAcrossOffices(
                $accessibleOffices->pluck('key')->all()
            );
            $combined = $this->filterStockCollection($combined, $search, $expiryFilter);
            $items = new \Illuminate\Pagination\LengthAwarePaginator(
                $combined->forPage((int) $request->input('page', 1), 50)->values(),
                $combined->count(),
                50,
                (int) $request->input('page', 1),
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } elseif (! $wizard && $officeKey !== PharmacyOffice::mainKey() && PharmacyOffice::find($officeKey)) {
            $combined = $this->officeStock->stocksForOffice($officeKey);
            $combined = $this->filterStockCollection($combined, $search, $expiryFilter);
            $items = new \Illuminate\Pagination\LengthAwarePaginator(
                $combined->forPage((int) $request->input('page', 1), 50)->values(),
                $combined->count(),
                50,
                (int) $request->input('page', 1),
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $items = $this->filteredEntries(
                $search,
                onlyPositiveAvailable: $wizard,
                expiryFilter: $expiryFilter,
            );
        }

        if ($request->boolean('ajax') || $request->wantsJson()) {
            return response()->json([
                'q' => $search,
                'html' => view('pharmacy.stock.partials.entries-table-body', [
                    'items' => $items,
                    'q' => $search,
                    'wizard' => $wizard,
                    'showOfficeColumn' => $showAllOffices,
                ])->render(),
                'pagination' => $items->links()->toHtml(),
                'count' => $items->total(),
            ]);
        }

        return view('pharmacy.stock.entries', [
            'items' => $items,
            'q' => $search,
            'wizard' => $wizard,
            'expiryMedicine' => $expiryMedicine,
            'expiryBucket' => $expiryBucket,
            'offices' => $accessibleOffices,
            'officeKey' => $showAllOffices ? 'all' : $officeKey,
            'showOfficeColumn' => $showAllOffices,
            'userIsMainOffice' => PharmacyOffice::userIsMain($user),
        ]);
    }

    public function edit(EntryStock $entry_stock): View
    {
        $entry_stock->load(['medicine', 'potency', 'packing', 'company', 'group', 'rack']);

        return view('pharmacy.stock.entry-form', [
            'stock' => $entry_stock,
            'medicines' => PharmacyMedicine::query()
                ->where(function (Builder $query) use ($entry_stock): void {
                    $query->where('can_be_sold', true)
                        ->orWhere('can_be_purchased', true)
                        ->orWhereNull('can_be_sold');
                    if ($entry_stock->medicine_id) {
                        $query->orWhere('id', $entry_stock->medicine_id);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
            'racks' => PharmacyRack::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, EntryStock $entry_stock): RedirectResponse
    {
        $data = $request->validate([
            'medicine_id' => ['required', 'exists:pharmacy_medicines,id'],
            'potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
            'stock_date' => ['nullable', 'date'],
            'item_qty' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'numeric', 'min:0'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'batch' => ['nullable', 'string', 'max:100'],
            'mfd_date' => ['nullable', 'string', 'max:20'],
            'exp_date' => ['nullable', 'date'],
            'hsn_code' => ['nullable', 'string', 'max:50'],
            'gst_percent' => ['nullable', 'numeric', 'min:0'],
        ]);

        $holdQty = (float) $entry_stock->hold_qty;
        if ((float) $data['stock'] < $holdQty) {
            throw ValidationException::withMessages([
                'stock' => sprintf(
                    'Stock cannot be less than hold quantity (%.2f).',
                    $holdQty
                ),
            ]);
        }

        $beforeStock = (float) $entry_stock->stock;

        $entry_stock->update([
            'medicine_id' => $data['medicine_id'],
            'potency_id' => $data['potency_id'] ?? null,
            'packing_id' => $data['packing_id'] ?? null,
            'company_id' => $data['company_id'] ?? null,
            'group_id' => $data['group_id'] ?? null,
            'rack_id' => $data['rack_id'] ?? null,
            'stock_date' => $data['stock_date'] ?? null,
            'item_qty' => $data['item_qty'],
            'stock' => $data['stock'],
            'mrp' => $data['mrp'],
            'batch' => $data['batch'] ?? null,
            'mfd_date' => $data['mfd_date'] ?? null,
            'exp_date' => $data['exp_date'] ?? null,
            'hsn_code' => $data['hsn_code'] ?? null,
            'gst_percent' => $data['gst_percent'] ?? 0,
        ]);

        $afterStock = (float) $entry_stock->stock;

        // EntryStock is logged manually (it is not package-auditable).
        $changes = $entry_stock->getChanges();
        unset($changes['updated_at']);
        if ($changes !== []) {
            $old = [];
            foreach (array_keys($changes) as $field) {
                $old[$field] = $entry_stock->getOriginal($field);
            }
            AuditLogger::record([
                'event' => 'updated',
                'module' => 'entry_stock',
                'auditable_type' => $entry_stock->getMorphClass(),
                'auditable_id' => $entry_stock->getKey(),
                'old_values' => $old,
                'new_values' => $changes,
            ]);
        }

        if (abs($afterStock - $beforeStock) > 0.0001) {
            AuditLogger::stock(
                $entry_stock,
                $afterStock >= $beforeStock ? 'stock_in' : 'stock_out',
                $beforeStock,
                $afterStock,
                'Stock entry manual edit',
                null,
                ['reference' => 'Stock Entry #'.$entry_stock->id]
            );
        }

        return redirect()
            ->route('stock.entries.edit', $entry_stock)
            ->with('status', 'Stock entry saved.');
    }

    public function rackDetails(Request $request): View
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $rackFilter = trim((string) $request->input('rack', ''));
        $expiryBucket = $this->normalizeExpiryBucket($request->input('expiry'));
        $perRackLimit = 100;

        $query = $this->baseStockQuery($search, expiryFilter: $expiryBucket);

        if ($rackFilter !== '') {
            $query->whereHas('rack', function (Builder $rack) use ($rackFilter): void {
                $this->whereInsensitive($rack, 'name', $rackFilter);
            });
        }

        // Totals per rack come from ONE aggregate query (no stock rows loaded).
        $totals = (clone $query)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw('rack_id, COUNT(*) as line_count, SUM(item_qty) as sum_item_qty, SUM(stock) as sum_stock, SUM(mrp) as sum_mrp, SUM(gst_percent) as sum_gst')
            ->groupBy('rack_id')
            ->get()
            ->keyBy(fn ($row): string => (string) ($row->rack_id ?? ''));

        $rackNames = PharmacyRack::query()
            ->whereIn('id', $totals->keys()->filter()->all())
            ->pluck('name', 'id');

        $rackList = $totals
            ->map(fn ($row, $key): array => [
                'id' => $row->rack_id,
                'name' => (string) $key === '' ? '—' : (string) ($rackNames[(int) $key] ?? '—'),
            ])
            ->sortBy('name')
            ->values();

        $totalCount = (int) $totals->sum('line_count');
        $rackTotal = $rackList->count();

        $lineRows = function (array $rack) use ($query, $perRackLimit) {
            $q = (clone $query)->orderByDesc('id');
            $rack['id'] === null ? $q->whereNull('rack_id') : $q->where('rack_id', $rack['id']);

            return $q->limit($perRackLimit)->get();
        };

        if ($rackFilter !== '') {
            // One rack selected: show ALL its lines, 100 per page.
            $pager = (clone $query)->orderByDesc('id')->paginate(100)->withQueryString();
            $pageRacks = $rackList;
            $linesFor = fn (array $rack) => $pager->getCollection()->values();
        } else {
            // All racks: 25 racks per page, latest 100 lines shown per rack.
            $page = max(1, (int) $request->input('page', 1));
            $pager = new \Illuminate\Pagination\LengthAwarePaginator(
                $rackList->forPage($page, 25)->values(),
                $rackTotal,
                25,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $pageRacks = $pager->getCollection();
            $linesFor = $lineRows;
        }

        $groups = $pageRacks->map(function (array $rack) use ($totals, $linesFor): array {
            $row = $totals->get((string) ($rack['id'] ?? ''));

            return [
                'rack' => $rack['name'],
                'count' => (int) ($row->line_count ?? 0),
                'item_qty' => (float) ($row->sum_item_qty ?? 0),
                'stock' => (float) ($row->sum_stock ?? 0),
                'mrp' => (float) ($row->sum_mrp ?? 0),
                'gst' => (float) ($row->sum_gst ?? 0),
                'lines' => $linesFor($rack),
            ];
        })->values();

        return view('pharmacy.stock.rack-details', [
            'groups' => $groups,
            'pager' => $pager,
            'rackTotal' => $rackTotal,
            'q' => $search,
            'rackFilter' => $rackFilter,
            'expiryBucket' => $expiryBucket,
            'totalCount' => $totalCount,
            'racks' => PharmacyRack::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function medicineDetails(Request $request): View
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $medicineId = $request->filled('medicine_id') ? $request->integer('medicine_id') : null;

        $query = $this->baseStockQuery($search);

        if ($medicineId) {
            $query->where('medicine_id', $medicineId);
        }

        // Paginate by MEDICINE (25 per page) so only a few hundred stock rows are loaded,
        // instead of every stock row in the database.
        $totalCount = (clone $query)->setEagerLoads([])->count();
        $medicineIds = (clone $query)->setEagerLoads([])->distinct()->pluck('medicine_id');

        $medicinePage = PharmacyMedicine::query()
            ->whereIn('id', $medicineIds)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $pageIds = $medicinePage->getCollection()->pluck('id');
        $byMedicine = (clone $query)
            ->whereIn('medicine_id', $pageIds)
            ->orderByDesc('id')
            ->get()
            ->groupBy('medicine_id');

        $groups = $medicinePage->getCollection()
            ->map(function (PharmacyMedicine $medicine) use ($byMedicine): array {
                $lines = $byMedicine->get($medicine->id, collect())->values();

                return [
                    'medicine' => (string) ($medicine->name ?: '—'),
                    'count' => $lines->count(),
                    'item_qty' => (float) $lines->sum('item_qty'),
                    'stock' => (float) $lines->sum('stock'),
                    'mrp' => (float) $lines->sum('mrp'),
                    'gst' => (float) $lines->sum('gst_percent'),
                    'lines' => $lines,
                ];
            })
            ->values();

        return view('pharmacy.stock.medicine-details', [
            'groups' => $groups,
            'medicinePage' => $medicinePage,
            'q' => $search,
            'medicineId' => $medicineId,
            'totalCount' => $totalCount,
            'medicines' => PharmacyMedicine::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @param  'expired'|'active'|string|null  $expiryFilter
     * @return LengthAwarePaginator<int, EntryStock>
     */
    private function filteredEntries(
        string $search,
        bool $onlyPositiveAvailable = false,
        ?string $expiryFilter = null,
    ): LengthAwarePaginator {
        return $this->baseStockQuery($search, $onlyPositiveAvailable, $expiryFilter)
            ->orderByDesc('id')
            ->paginate(80)
            ->withQueryString();
    }

    private function normalizeExpiryBucket(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }
        if (in_array($raw, ['expired', 'safe', 'no_expiry'], true)) {
            return $raw;
        }
        if (preg_match('/^expiring_(\d+)$/', $raw, $matches)) {
            $days = (int) $matches[1];
            if (in_array($days, EntryStock::expiringDayBuckets(), true)) {
                return 'expiring_'.$days;
            }
        }
        if (ctype_digit($raw) && in_array((int) $raw, EntryStock::expiringDayBuckets(), true)) {
            return 'expiring_'.(int) $raw;
        }

        return null;
    }

    /**
     * @param  Collection<int, EntryStock>  $stocks
     * @return Collection<int, EntryStock>
     */
    private function filterStockCollection($stocks, string $search, ?string $expiryFilter)
    {
        if ($expiryFilter) {
            $stocks = $stocks->filter(function (EntryStock $stock) use ($expiryFilter): bool {
                return ($stock->expiry_color_state ?: $stock->computeExpiryColorState()) === $expiryFilter;
            })->values();
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $stocks = $stocks->filter(function (EntryStock $stock) use ($needle): bool {
                $hay = mb_strtolower(implode(' ', array_filter([
                    $stock->medicine?->name,
                    $stock->potency?->name,
                    $stock->packing?->name,
                    $stock->company?->name,
                    $stock->batch,
                    $stock->rack?->name,
                    $stock->getAttribute('office_name'),
                ])));

                return str_contains($hay, $needle);
            })->values();
        }

        return $stocks;
    }

    /**
     * @param  'expired'|'active'|string|null  $expiryFilter
     * @return Builder<EntryStock>
     */
    private function baseStockQuery(
        string $search,
        bool $onlyPositiveAvailable = false,
        ?string $expiryFilter = null,
    ): Builder {
        $query = EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack.stockLocations'])
            ->whereNotNull('medicine_id')
            ->whereHas('medicine', function (Builder $m): void {
                $m->whereNotNull('name')->where('name', '!=', '');
            });

        if ($onlyPositiveAvailable) {
            // Search Stock (invoice wizard): hide batches with no sellable qty.
            $query->whereRaw('(stock - COALESCE(hold_qty, 0)) > 0');
        }

        if ($expiryFilter === 'expired') {
            $query->whereNotNull('exp_date')
                ->whereDate('exp_date', '<', now()->toDateString());
        } elseif ($expiryFilter === 'active') {
            $query->where(function (Builder $q): void {
                $q->whereNull('exp_date')
                    ->orWhereDate('exp_date', '>=', now()->toDateString());
            });
        } elseif ($expiryFilter === 'safe') {
            $query->whereNotNull('exp_date')
                ->whereDate('exp_date', '>', now()->copy()->addDays(210)->toDateString());
        } elseif ($expiryFilter === 'no_expiry') {
            $query->whereNull('exp_date');
        } elseif (is_string($expiryFilter) && preg_match('/^expiring_(\d+)$/', $expiryFilter, $matches)) {
            $days = (int) $matches[1];
            $buckets = EntryStock::expiringDayBuckets();
            $index = array_search($days, $buckets, true);
            $lower = $index === 0 || $index === false
                ? now()->toDateString()
                : now()->copy()->addDays($buckets[$index - 1] + 1)->toDateString();
            $upper = now()->copy()->addDays($days)->toDateString();
            $query->whereNotNull('exp_date')
                ->whereDate('exp_date', '>=', $lower)
                ->whereDate('exp_date', '<=', $upper);
        }

        if ($search !== '') {
            // One letter = starts-with (A/a same). Longer text = contains, still case-insensitive.
            $pattern = mb_strlen($search) === 1
                ? $search.'%'
                : '%'.$search.'%';

            $query->where(function (Builder $q) use ($pattern, $search): void {
                $this->whereInsensitive($q, 'batch', $pattern);
                $this->orWhereInsensitive($q, 'hsn_code', $pattern);
                $this->orWhereInsensitive($q, 'mfd_date', $pattern);
                if (ctype_digit($search)) {
                    $q->orWhere('id', 'like', $pattern);
                }

                $q->orWhereHas('medicine', fn (Builder $m) => $this->whereInsensitive($m, 'name', $pattern));
                $q->orWhereHas('potency', fn (Builder $p) => $this->whereInsensitive($p, 'name', $pattern));
                $q->orWhereHas('packing', fn (Builder $p) => $this->whereInsensitive($p, 'name', $pattern));
                $q->orWhereHas('company', fn (Builder $c) => $this->whereInsensitive($c, 'name', $pattern));
                $q->orWhereHas('group', fn (Builder $g) => $this->whereInsensitive($g, 'name', $pattern));
                $q->orWhereHas('rack', fn (Builder $r) => $this->whereInsensitive($r, 'name', $pattern));
            });
        }

        return $query;
    }

    private function whereInsensitive(Builder $query, string $column, string $pattern): void
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->where($column, 'ilike', $pattern);

            return;
        }

        $query->whereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($pattern)]);
    }

    private function orWhereInsensitive(Builder $query, string $column, string $pattern): void
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->orWhere($column, 'ilike', $pattern);

            return;
        }

        $query->orWhereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($pattern)]);
    }
}
