<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyPotency;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PotencyController extends Controller
{
    use QuickStoresByName;

    /**
     * Quick-create from invoice Potency typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed($request, PharmacyPotency::class, 'pharmacy_potencies', 'potency');
    }

    public function quickUpdate(Request $request, PharmacyPotency $potency): JsonResponse
    {
        return $this->quickUpdateNamed($request, $potency, 'pharmacy_potencies', 'potency');
    }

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
        $potency = PharmacyPotency::create($this->validatedName($request));
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.potencies.edit', $potency)->with('success', 'Potency created.');
    }

    public function edit(PharmacyPotency $potency): View
    {
        return view('pharmacy.masters.potencies.form', ['item' => $potency]);
    }

    public function update(Request $request, PharmacyPotency $potency): RedirectResponse
    {
        $potency->update($this->validatedName($request, $potency->id));
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.potencies.edit', $potency)->with('success', 'Potency updated.');
    }

    public function destroy(PharmacyPotency $potency): RedirectResponse
    {
        // Soft-delete only: remove from master lists/options. Invoice/stock rows keep
        // their potency_id and historical content stays intact.
        $potency->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.potencies.index')
            ->with('success', 'Potency deleted. Existing transactions were not changed.');
    }

    /**
     * @return array{name: string}
     */
    private function validatedName(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $name = mb_strtoupper(trim((string) $data['name']));
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'The name field is required.',
            ]);
        }

        $exists = PharmacyPotency::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('name', $name)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'The name has already been taken.',
            ]);
        }

        return ['name' => $name];
    }
}
