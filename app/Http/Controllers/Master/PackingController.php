<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyPacking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackingController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyPacking::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.packings.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.packings.form', ['item' => new PharmacyPacking]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_packings,name'],
        ]);

        PharmacyPacking::create($data);

        return redirect()->route('masters.packings.index')->with('success', 'Packing created.');
    }

    public function edit(PharmacyPacking $packing): View
    {
        return view('pharmacy.masters.packings.form', ['item' => $packing]);
    }

    public function update(Request $request, PharmacyPacking $packing): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_packings', 'name')->ignore($packing->id)],
        ]);

        $packing->update($data);

        return redirect()->route('masters.packings.index')->with('success', 'Packing updated.');
    }

    public function destroy(PharmacyPacking $packing): RedirectResponse
    {
        $packing->delete();

        return redirect()->route('masters.packings.index')->with('success', 'Packing deleted.');
    }
}
