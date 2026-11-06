<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\NamesSortedPager;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GroupController extends Controller
{
    use NamesSortedPager;
    use QuickStoresByName;

    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed(
            $request,
            PharmacyGroup::class,
            'pharmacy_groups',
            'group',
            [
                'type' => 'rate',
                'tax' => 5,
            ],
        );
    }

    public function quickUpdate(Request $request, PharmacyGroup $group): JsonResponse
    {
        return $this->quickUpdateNamed($request, $group, 'pharmacy_groups', 'group');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyGroup::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('hsn', 'like', '%'.$q.'%')
                        ->orWhere('type', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.masters.groups.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.groups.form', $this->formData(new PharmacyGroup([
            'type' => 'rate',
            'tax' => 12,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $group = DB::transaction(function () use ($data, $request) {
            $group = PharmacyGroup::create($data);
            $this->syncLinks($group, $request);

            return $group;
        });

        // Linked products update pharmacy_group_id — refresh CI/SI medicine options (data-group-id).
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.groups.edit', $group)
            ->with('success', 'Group created.');
    }

    public function edit(PharmacyGroup $group): View
    {
        $group->load(['productLinks', 'potencyLinks']);

        return view('pharmacy.masters.groups.form', $this->formData($group));
    }

    public function update(Request $request, PharmacyGroup $group): RedirectResponse
    {
        $data = $this->validated($request, $group->id);

        DB::transaction(function () use ($group, $data, $request) {
            $group->update($data);
            $this->syncLinks($group, $request);
        });

        // Linked products update pharmacy_group_id — refresh CI/SI medicine options (data-group-id).
        PharmacyMasterOptions::forgetAll();

        return redirect()
            ->route('masters.groups.edit', $group)
            ->with('success', 'Group updated.');
    }

    public function destroy(PharmacyGroup $group): RedirectResponse
    {
        $group->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.groups.index')->with('success', 'Group deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(PharmacyGroup $item): array
    {
        return array_merge([
            'item' => $item,
            'medicines' => PharmacyMedicine::orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::orderBy('name')->get(['id', 'name']),
            'companies' => PharmacyCompany::orderBy('name')->get(['id', 'name']),
            'productLinks' => old('product_links', $item->exists
                ? $item->productLinks->map(fn ($l) => [
                    'medicine_id' => $l->medicine_id,
                    'potency_id' => $l->potency_id,
                    'packing_id' => $l->packing_id,
                    'company_id' => $l->company_id,
                    'tax' => $l->tax,
                    'hsn' => $l->hsn,
                ])->all()
                : [['medicine_id' => '', 'potency_id' => '', 'packing_id' => '', 'company_id' => '', 'tax' => '0', 'hsn' => '']]),
            'potencyLinks' => old('potency_links', $item->exists
                ? $item->potencyLinks->map(fn ($l) => [
                    'potency_id' => $l->potency_id,
                    'tax' => $l->tax,
                    'hsn' => $l->hsn,
                ])->all()
                : [['potency_id' => '', 'tax' => '0', 'hsn' => '']]),
        ], $item->exists ? $this->pagerFor($item) : [
            'position' => null,
            'total' => PharmacyGroup::count(),
            'prevId' => null,
            'nextId' => null,
        ]);
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(PharmacyGroup $group): array
    {
        return $this->pagerForNamed($group);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_groups', 'name')->ignore($ignoreId)],
            'hsn' => ['nullable', 'string', 'max:50'],
            'type' => ['required', Rule::in(['rate', 'mrp'])],
            'tax' => ['required', 'numeric'],
            'product_links' => ['nullable', 'array'],
            'product_links.*.medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'product_links.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'product_links.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'product_links.*.company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'product_links.*.tax' => ['nullable', 'numeric'],
            'product_links.*.hsn' => ['nullable', 'string', 'max:50'],
            'potency_links' => ['nullable', 'array'],
            'potency_links.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'potency_links.*.tax' => ['nullable', 'numeric'],
            'potency_links.*.hsn' => ['nullable', 'string', 'max:50'],
        ]);

        $tax = (float) $data['tax'];
        if (! in_array($tax, [5.0, 12.0, 18.0], true)) {
            throw ValidationException::withMessages([
                'tax' => 'Group tax must be 5%, 12%, or 18% only.',
            ]);
        }

        return [
            'name' => $data['name'],
            'hsn' => $data['hsn'] ?? null,
            'type' => $data['type'],
            'tax' => $tax,
        ];
    }

    private function syncLinks(PharmacyGroup $group, Request $request): void
    {
        $previousMedicineIds = $group->productLinks()
            ->whereNotNull('medicine_id')
            ->pluck('medicine_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $group->productLinks()->delete();
        $linkedMedicineIds = [];

        foreach ($request->input('product_links', []) as $line) {
            $hasAny = filled($line['medicine_id'] ?? null)
                || filled($line['potency_id'] ?? null)
                || filled($line['packing_id'] ?? null)
                || filled($line['company_id'] ?? null)
                || filled($line['hsn'] ?? null);
            if (! $hasAny) {
                continue;
            }

            $medicineId = filled($line['medicine_id'] ?? null) ? (int) $line['medicine_id'] : null;
            if ($medicineId) {
                $linkedMedicineIds[] = $medicineId;
            }

            $group->productLinks()->create([
                'medicine_id' => $medicineId,
                'potency_id' => $line['potency_id'] ?: null,
                'packing_id' => $line['packing_id'] ?: null,
                'company_id' => $line['company_id'] ?: null,
                'tax' => (float) ($line['tax'] ?? 0),
                'hsn' => $line['hsn'] ?? null,
            ]);
        }

        // Keep Product master group in sync so supplier invoice lines pick Group automatically.
        if ($linkedMedicineIds !== []) {
            PharmacyMedicine::query()
                ->whereIn('id', $linkedMedicineIds)
                ->update(['pharmacy_group_id' => $group->id]);
        }

        $detachIds = array_values(array_diff($previousMedicineIds, $linkedMedicineIds));
        if ($detachIds !== []) {
            PharmacyMedicine::query()
                ->whereIn('id', $detachIds)
                ->where('pharmacy_group_id', $group->id)
                ->update(['pharmacy_group_id' => null]);
        }

        $group->potencyLinks()->delete();
        foreach ($request->input('potency_links', []) as $line) {
            $hasAny = filled($line['potency_id'] ?? null) || filled($line['hsn'] ?? null);
            if (! $hasAny) {
                continue;
            }
            $group->potencyLinks()->create([
                'potency_id' => $line['potency_id'] ?: null,
                'tax' => (float) ($line['tax'] ?? 0),
                'hsn' => $line['hsn'] ?? null,
            ]);
        }
    }
}
