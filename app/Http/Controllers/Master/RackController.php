<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyRack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RackController extends Controller
{
    use QuickStoresByName;

    /**
     * Quick-create from invoice Rack typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed($request, PharmacyRack::class, 'pharmacy_racks', 'rack');
    }

    public function quickUpdate(Request $request, PharmacyRack $rack): JsonResponse
    {
        return $this->quickUpdateNamed($request, $rack, 'pharmacy_racks', 'rack');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyRack::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('position', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.masters.racks.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.racks.form', [
            'item' => new PharmacyRack,
            'position' => null,
            'total' => PharmacyRack::count(),
            'prevId' => null,
            'nextId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_racks,name'],
            'position' => ['nullable', 'string', 'max:255'],
        ]);

        $rack = PharmacyRack::create($data);

        return redirect()
            ->route('masters.racks.edit', $rack)
            ->with('success', 'Rack created.');
    }

    public function edit(PharmacyRack $rack): View
    {
        return view('pharmacy.masters.racks.form', array_merge([
            'item' => $rack,
        ], $this->pagerFor($rack)));
    }

    public function update(Request $request, PharmacyRack $rack): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_racks', 'name')->ignore($rack->id)],
            'position' => ['nullable', 'string', 'max:255'],
        ]);

        $rack->update($data);

        return redirect()
            ->route('masters.racks.edit', $rack)
            ->with('success', 'Rack updated.');
    }

    public function destroy(PharmacyRack $rack): RedirectResponse
    {
        $rack->delete();

        return redirect()->route('masters.racks.index')->with('success', 'Rack deleted.');
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(PharmacyRack $rack): array
    {
        $ids = PharmacyRack::query()->orderBy('name')->orderBy('id')->pluck('id')->all();
        $total = count($ids);
        $index = array_search($rack->id, $ids, true);
        $position = $index === false ? 0 : $index + 1;

        return [
            'position' => $position,
            'total' => $total,
            'prevId' => $index !== false && $index > 0 ? $ids[$index - 1] : null,
            'nextId' => $index !== false && $index < $total - 1 ? $ids[$index + 1] : null,
        ];
    }
}
