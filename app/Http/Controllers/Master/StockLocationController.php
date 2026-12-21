<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockLocationController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyStockLocation::query()
            ->with('racks')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.stock-locations.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.stock-locations.form', [
            'item' => new PharmacyStockLocation,
            'racks' => PharmacyRack::orderBy('name')->get(),
            'selectedRacks' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rack_ids' => ['nullable', 'array'],
            'rack_ids.*' => ['exists:pharmacy_racks,id'],
        ]);

        $location = PharmacyStockLocation::create(['name' => $data['name']]);
        $location->racks()->sync($data['rack_ids'] ?? []);

        return redirect()->route('masters.stock-locations.edit', $location)->with('success', 'Stock location created.');
    }

    public function edit(PharmacyStockLocation $stock_location): View
    {
        return view('pharmacy.masters.stock-locations.form', [
            'item' => $stock_location,
            'racks' => PharmacyRack::orderBy('name')->get(),
            'selectedRacks' => $stock_location->racks()->pluck('pharmacy_racks.id')->all(),
        ]);
    }

    public function update(Request $request, PharmacyStockLocation $stock_location): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rack_ids' => ['nullable', 'array'],
            'rack_ids.*' => ['exists:pharmacy_racks,id'],
        ]);

        $stock_location->update(['name' => $data['name']]);
        $stock_location->racks()->sync($data['rack_ids'] ?? []);

        return redirect()->route('masters.stock-locations.edit', $stock_location)->with('success', 'Stock location updated.');
    }

    public function destroy(PharmacyStockLocation $stock_location): RedirectResponse
    {
        $stock_location->delete();

        return redirect()->route('masters.stock-locations.index')->with('success', 'Stock location deleted.');
    }
}
