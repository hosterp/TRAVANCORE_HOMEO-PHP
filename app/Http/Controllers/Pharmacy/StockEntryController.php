<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\EntryStock;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRack;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StockEntryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $items = $this->filteredEntries($search);

        $wizard = $request->boolean('wizard');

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
        ]);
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
     * @return LengthAwarePaginator<int, EntryStock>
     */
    private function filteredEntries(string $search): LengthAwarePaginator
    {
        return $this->baseStockQuery($search)
            ->orderByDesc('id')
            ->paginate(80)
            ->withQueryString();
    }

    /**
     * @return Builder<EntryStock>
     */
    private function baseStockQuery(string $search): Builder
    {
        $query = EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack.stockLocations'])
            ->whereNotNull('medicine_id')
            ->whereHas('medicine', function (Builder $m): void {
                $m->whereNotNull('name')->where('name', '!=', '');
            });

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
