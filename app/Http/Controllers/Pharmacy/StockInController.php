<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockIn;
use App\Models\PharmacyStockLocation;
use App\Services\Pharmacy\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(): View
    {
        return view('pharmacy.stock.stock-ins-index', [
            'items' => PharmacyStockIn::query()
                ->with('location')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new PharmacyStockIn([
            'date' => now()->toDateString(),
            'state' => 'draft',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $stockIn = PharmacyStockIn::query()->create([
            'name' => 'SIN/',
            'date' => $data['date'],
            'stock_location_id' => $data['stock_location_id'],
            'remarks' => $data['remarks'] ?? null,
            'state' => 'draft',
        ]);
        $stockIn->name = 'SIN/'.now()->format('Y').'/'.str_pad((string) $stockIn->id, 4, '0', STR_PAD_LEFT);
        $stockIn->save();

        $this->syncLines($stockIn, $data['lines'] ?? []);

        if (($data['action'] ?? 'draft') === 'stock_in') {
            return $this->confirmAndRedirect($stockIn);
        }

        return redirect()
            ->route('stock.stock-ins.show', $stockIn)
            ->with('status', 'Stock In draft saved.');
    }

    public function show(PharmacyStockIn $stock_in): View
    {
        $stock_in->load([
            'location',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
            'lines.company',
            'lines.group',
            'lines.rack',
        ]);

        return view('pharmacy.stock.stock-in-show', [
            'stockIn' => $stock_in,
        ]);
    }

    public function edit(PharmacyStockIn $stock_in): View|RedirectResponse
    {
        if ($stock_in->isStockedIn()) {
            return redirect()->route('stock.stock-ins.show', $stock_in);
        }

        $stock_in->load('lines');

        return $this->form($stock_in);
    }

    public function update(Request $request, PharmacyStockIn $stock_in): RedirectResponse
    {
        if ($stock_in->isStockedIn()) {
            return back()->withErrors(['state' => 'Stocked In documents cannot be edited.']);
        }

        $data = $this->validated($request);

        $stock_in->update([
            'date' => $data['date'],
            'stock_location_id' => $data['stock_location_id'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        $stock_in->lines()->delete();
        $this->syncLines($stock_in, $data['lines'] ?? []);

        if (($data['action'] ?? 'draft') === 'stock_in') {
            return $this->confirmAndRedirect($stock_in->fresh('lines'));
        }

        return redirect()
            ->route('stock.stock-ins.show', $stock_in)
            ->with('status', 'Stock In updated.');
    }

    public function confirm(PharmacyStockIn $stock_in): RedirectResponse
    {
        return $this->confirmAndRedirect($stock_in->fresh('lines'));
    }

    private function confirmAndRedirect(PharmacyStockIn $stockIn): RedirectResponse
    {
        try {
            $this->stock->confirmStockIn($stockIn);
        } catch (ValidationException $e) {
            return redirect()
                ->route('stock.stock-ins.show', $stockIn)
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('stock.stock-ins.show', $stockIn)
            ->with('status', 'Stock In completed. Entry stock updated.');
    }

    private function form(PharmacyStockIn $stockIn): View
    {
        return view('pharmacy.stock.stock-in-form', [
            'stockIn' => $stockIn,
            'locations' => PharmacyStockLocation::query()->orderBy('name')->get(),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
            'racks' => PharmacyRack::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'stock_location_id' => ['required', 'exists:pharmacy_stock_locations,id'],
            'remarks' => ['nullable', 'string'],
            'action' => ['nullable', 'in:draft,stock_in'],
            'lines' => ['nullable', 'array'],
            'lines.*.medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'lines.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'lines.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'lines.*.company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'lines.*.rack_id' => ['nullable', 'exists:pharmacy_racks,id'],
            'lines.*.batch' => ['nullable', 'string', 'max:100'],
            'lines.*.qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.mrp' => ['nullable', 'numeric', 'min:0'],
            'lines.*.mfd_date' => ['nullable', 'string', 'max:50'],
            'lines.*.exp_date' => ['nullable', 'date'],
            'lines.*.hsn_code' => ['nullable', 'string', 'max:50'],
            'lines.*.gst_percent' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function syncLines(PharmacyStockIn $stockIn, array $lines): void
    {
        foreach ($lines as $line) {
            $medicineId = $line['medicine_id'] ?? null;
            $qty = (float) ($line['qty'] ?? 0);
            if (! $medicineId || $qty <= 0) {
                continue;
            }

            $stockIn->lines()->create([
                'medicine_id' => $medicineId,
                'potency_id' => ($line['potency_id'] ?? null) ?: null,
                'packing_id' => ($line['packing_id'] ?? null) ?: null,
                'company_id' => ($line['company_id'] ?? null) ?: null,
                'group_id' => ($line['group_id'] ?? null) ?: null,
                'rack_id' => ($line['rack_id'] ?? null) ?: null,
                'batch' => $line['batch'] ?? null,
                'qty' => $qty,
                'mrp' => (float) ($line['mrp'] ?? 0),
                'mfd_date' => $line['mfd_date'] ?? null,
                'exp_date' => $line['exp_date'] ?? null,
                'hsn_code' => $line['hsn_code'] ?? null,
                'gst_percent' => (float) ($line['gst_percent'] ?? 0),
                'line_uid' => (string) Str::uuid(),
            ]);
        }
    }
}
