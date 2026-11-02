<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyMedicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MedicineController extends Controller
{
    use QuickStoresByName;

    /**
     * Quick-create from invoice Product typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed(
            $request,
            PharmacyMedicine::class,
            'pharmacy_medicines',
            'medicine',
            [
                'is_available' => true,
                'can_be_sold' => true,
                'can_be_purchased' => true,
            ],
        );
    }

    public function quickUpdate(Request $request, PharmacyMedicine $medicine): JsonResponse
    {
        return $this->quickUpdateNamed($request, $medicine, 'pharmacy_medicines', 'medicine');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyMedicine::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.medicines.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.medicines.form', [
            'item' => new PharmacyMedicine(['is_available' => true, 'can_be_sold' => true, 'can_be_purchased' => true]),
            'position' => null,
            'total' => PharmacyMedicine::count(),
            'prevId' => null,
            'nextId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $medicine = PharmacyMedicine::create($data);

        return redirect()
            ->route('masters.medicines.edit', $medicine)
            ->with('success', 'Medicine created.');
    }

    public function edit(PharmacyMedicine $medicine): View
    {
        return view('pharmacy.masters.medicines.form', array_merge([
            'item' => $medicine,
        ], $this->pagerFor($medicine)));
    }

    public function update(Request $request, PharmacyMedicine $medicine): RedirectResponse
    {
        $data = $this->validated($request, $medicine->id);
        $medicine->update($data);

        return redirect()
            ->route('masters.medicines.edit', $medicine)
            ->with('success', 'Medicine updated.');
    }

    public function destroy(PharmacyMedicine $medicine): RedirectResponse
    {
        $medicine->delete();

        return redirect()->route('masters.medicines.index')->with('success', 'Medicine deleted.');
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(PharmacyMedicine $medicine): array
    {
        $ids = PharmacyMedicine::query()->orderBy('name')->orderBy('id')->pluck('id')->all();
        $total = count($ids);
        $index = array_search($medicine->id, $ids, true);
        $position = $index === false ? 0 : $index + 1;

        return [
            'position' => $position,
            'total' => $total,
            'prevId' => $index !== false && $index > 0 ? $ids[$index - 1] : null,
            'nextId' => $index !== false && $index < $total - 1 ? $ids[$index + 1] : null,
        ];
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('pharmacy_medicines', 'name')->ignore($ignoreId),
            ],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
            'can_be_sold' => ['sometimes', 'boolean'],
            'can_be_purchased' => ['sometimes', 'boolean'],
        ]);

        $exists = PharmacyMedicine::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'The medicine name has already been taken.',
            ]);
        }

        $data['is_available'] = $request->boolean('is_available');
        $data['can_be_sold'] = $request->boolean('can_be_sold');
        $data['can_be_purchased'] = $request->boolean('can_be_purchased');

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('medicines', 'public');
        }

        unset($data['image']);

        return $data;
    }
}
