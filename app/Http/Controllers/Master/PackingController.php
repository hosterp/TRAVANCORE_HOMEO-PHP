<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyPacking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackingController extends Controller
{
    use QuickStoresByName;

    /**
     * Quick-create from invoice Packing typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed($request, PharmacyPacking::class, 'pharmacy_packings', 'packing');
    }

    public function quickUpdate(Request $request, PharmacyPacking $packing): JsonResponse
    {
        return $this->quickUpdateNamed($request, $packing, 'pharmacy_packings', 'packing');
    }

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
        $packing = PharmacyPacking::create($this->validatedName($request));

        return redirect()->route('masters.packings.edit', $packing)->with('success', 'Packing Created.');
    }

    public function edit(PharmacyPacking $packing): View
    {
        return view('pharmacy.masters.packings.form', ['item' => $packing]);
    }

    public function update(Request $request, PharmacyPacking $packing): RedirectResponse
    {
        $packing->update($this->validatedName($request, $packing->id));

        return redirect()->route('masters.packings.edit', $packing)->with('success', 'Packing updated.');
    }

    public function destroy(PharmacyPacking $packing): RedirectResponse
    {
        $packing->delete();

        return redirect()->route('masters.packings.index')->with('success', 'Packing deleted.');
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

        $exists = PharmacyPacking::query()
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
