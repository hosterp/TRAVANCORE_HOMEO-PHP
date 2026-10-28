<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyPotency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PotencyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyPotency::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.potencies.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.potencies.form', ['item' => new PharmacyPotency]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_potencies,name'],
        ]);

        PharmacyPotency::create($data);

        return redirect()->route('masters.potencies.index')->with('success', 'Potency created.');
    }

    public function edit(PharmacyPotency $potency): View
    {
        return view('pharmacy.masters.potencies.form', ['item' => $potency]);
    }

    public function update(Request $request, PharmacyPotency $potency): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_potencies', 'name')->ignore($potency->id)],
        ]);

        $potency->update($data);

        return redirect()->route('masters.potencies.index')->with('success', 'Potency updated.');
    }

    public function destroy(PharmacyPotency $potency): RedirectResponse
    {
        $potency->delete();

        return redirect()->route('masters.potencies.index')->with('success', 'Potency deleted.');
    }
}
