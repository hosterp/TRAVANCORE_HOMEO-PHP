<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\NamesSortedPager;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MedicineController extends Controller
{
    use NamesSortedPager;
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
            'groups' => PharmacyGroup::query()->orderBy('name')->get(),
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
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.medicines.edit', $medicine)
            ->with('success', 'Medicine created.');
    }

    public function edit(PharmacyMedicine $medicine): View
    {
        return view('pharmacy.masters.medicines.form', array_merge([
            'item' => $medicine,
            'groups' => PharmacyGroup::query()->orderBy('name')->get(),
        ], $this->pagerFor($medicine)));
    }

    public function update(Request $request, PharmacyMedicine $medicine): RedirectResponse
    {
        $data = $this->validated($request, $medicine->id);
        $medicine->update($data);
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.medicines.edit', $medicine)
            ->with('success', 'Medicine updated.');
    }

    public function destroy(PharmacyMedicine $medicine): RedirectResponse
    {
        $medicine->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.medicines.index')->with('success', 'Medicine deleted.');
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(PharmacyMedicine $medicine): array
    {
        return $this->pagerForNamed($medicine);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
            'pharmacy_group_id' => ['nullable', 'exists:pharmacy_groups,id'],
        ]);

        $name = mb_strtoupper(trim((string) $data['name']));
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'The medicine name field is required.',
            ]);
        }

        // Names are stored UPPERCASE + trimmed; equality hits pharmacy_medicines_name_unique.
        $exists = PharmacyMedicine::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('name', $name)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'The medicine name has already been taken.',
            ]);
        }

        $data['name'] = $name;
        $data['is_available'] = $request->boolean('is_available');
        // Sold/purchased flags are no longer edited on the form — keep both enabled.
        $data['can_be_sold'] = true;
        $data['can_be_purchased'] = true;

        if (! $data['is_available']) {
            $data['pharmacy_group_id'] = null;
        }

        // Never clear image_path on a normal save — only replace when a valid new file is uploaded.
        unset($data['image'], $data['image_path']);

        $upload = $request->file('image');
        if ($upload && $upload->isValid()) {
            $storedPath = $upload->store('medicines', 'public');
            if ($storedPath) {
                $medicine = $ignoreId ? PharmacyMedicine::query()->find($ignoreId) : null;
                $previous = $medicine?->image_path;
                $data['image_path'] = $storedPath;
                if (
                    $previous
                    && $previous !== $storedPath
                    && ! str_starts_with((string) $previous, 'http')
                ) {
                    Storage::disk('public')->delete($previous);
                }
            }
        }

        return $data;
    }
}
