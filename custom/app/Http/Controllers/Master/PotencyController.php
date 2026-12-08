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
    public function index(): View
    {
        return view('pharmacy.masters.potencies.index', [
            'items' => PharmacyPotency::query()->orderBy('name')->paginate(20),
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
        // Soft-delete only: remove from master lists/options. Invoice/stock rows keep
        // their potency_id and historical content stays intact.
        $potency->delete();

        return redirect()
            ->route('masters.potencies.index')
            ->with('success', 'Potency deleted. Existing transactions were not changed.');
    }
}
