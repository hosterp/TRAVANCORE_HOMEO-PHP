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
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $wizard = $request->boolean('wizard');
        // Invoice Search Stock: expiry checkbox → expired only; otherwise non-expired only.
        $expiryMedicine = $wizard && $request->boolean('expiry_medicine');
        $items = $this->filteredEntries(
            $search,
            onlyPositiveAvailable: $wizard,
            expiryFilter: $wizard ? ($expiryMedicine ? 'expired' : 'active') : null,
        );

        if ($request->boolean('ajax') || $request->wantsJson()) {
            return response()->json([
                'q' => $search,
                'html' => view('pharmacy.stock.partials.entries-table-body', [
                    'items' => $items,
                    'q' => $search,
                    'wizard' => $wizard,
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

        return redirect()
            ->route('stock.entries.edit', $entry_stock)
            ->with('status', 'Stock entry saved.');
    }

    public function rackDetails(Request $request): View
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $rackFilter = trim((string) $request->input('rack', ''));

        $query = $this->baseStockQuery($search);

        if ($rackFilter !== '') {
            $query->whereHas('rack', function (Builder $rack) use ($rackFilter): void {
                $this->whereInsensitive($rack, 'name', $rackFilter);
            });
        }

        $stocks = $query
            ->orderByDesc('id')
            ->get()
            ->sortBy([
                fn (EntryStock $stock): string => (string) ($stock->rack?->name ?: '—'),
                fn (EntryStock $stock): int => -1 * (int) $stock->id,
            ])
            ->values();

        $groups = $stocks
            ->groupBy(fn (EntryStock $stock): string => (string) ($stock->rack?->name ?: '—'))
            ->map(function (Collection $lines, string $rackName): array {
                return [
                    'rack' => $rackName,
                    'count' => $lines->count(),
                    'item_qty' => (float) $lines->sum('item_qty'),
                    'stock' => (float) $lines->sum('stock'),
                    'mrp' => (float) $lines->sum('mrp'),
                    'gst' => (float) $lines->sum('gst_percent'),
                    'lines' => $lines->values(),
                ];
            })
            ->values();

        return view('pharmacy.stock.rack-details', [
            'groups' => $groups,
            'q' => $search,
            'rackFilter' => $rackFilter,
            'totalCount' => $stocks->count(),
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

        $stocks = $query
            ->orderByDesc('id')
            ->get()
            ->sortBy([
                fn (EntryStock $stock): string => mb_strtoupper((string) ($stock->medicine?->name ?: '—')),
                fn (EntryStock $stock): int => -1 * (int) $stock->id,
            ])
            ->values();

        $groups = $stocks
            ->groupBy(fn (EntryStock $stock): string => (string) ($stock->medicine?->name ?: '—'))
            ->map(function (Collection $lines, string $medicineName): array {
                return [
                    'medicine' => $medicineName,
                    'count' => $lines->count(),
                    'item_qty' => (float) $lines->sum('item_qty'),
                    'stock' => (float) $lines->sum('stock'),
                    'mrp' => (float) $lines->sum('mrp'),
                    'gst' => (float) $lines->sum('gst_percent'),
                    'lines' => $lines->values(),
                ];
            })
            ->values();

        return view('pharmacy.stock.medicine-details', [
            'groups' => $groups,
            'q' => $search,
            'medicineId' => $medicineId,
            'totalCount' => $stocks->count(),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @param  'expired'|'active'|null  $expiryFilter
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

    /**
     * @param  'expired'|'active'|null  $expiryFilter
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
