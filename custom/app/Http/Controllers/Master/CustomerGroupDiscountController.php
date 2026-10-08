<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\CustomerGroupDiscount;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerGroupDiscountController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = CustomerGroupDiscount::query()
            ->with(['category', 'lines'])
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('category', fn ($c) => $c->where('name', 'like', '%'.$q.'%'));
            })
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.masters.customer-group-discounts.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.customer-group-discounts.form', $this->formData(new CustomerGroupDiscount));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $discount = DB::transaction(function () use ($data) {
            $discount = CustomerGroupDiscount::create([
                'customer_discount_id' => $data['customer_discount_id'],
            ]);
            $this->syncLines($discount, $data['lines'] ?? []);

            return $discount;
        });

        return redirect()
            ->route('masters.customer-group-discounts.edit', $discount)
            ->with('success', 'Customer group discount created.');
    }

    public function edit(CustomerGroupDiscount $customer_group_discount): View
    {
        $customer_group_discount->load(['lines', 'category']);

        return view('pharmacy.masters.customer-group-discounts.form', $this->formData($customer_group_discount));
    }

    public function update(Request $request, CustomerGroupDiscount $customer_group_discount): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($customer_group_discount, $data) {
            $customer_group_discount->update(['customer_discount_id' => $data['customer_discount_id']]);
            $customer_group_discount->lines()->delete();
            $this->syncLines($customer_group_discount, $data['lines'] ?? []);
        });

        return redirect()
            ->route('masters.customer-group-discounts.edit', $customer_group_discount)
            ->with('success', 'Customer group discount updated.');
    }

    public function destroy(CustomerGroupDiscount $customer_group_discount): RedirectResponse
    {
        $customer_group_discount->delete();

        return redirect()->route('masters.customer-group-discounts.index')->with('success', 'Customer group discount deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_discount_id' => ['required', 'exists:customer_discounts,id'],
            'lines' => ['nullable', 'array'],
            'lines.*.company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'lines.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'lines.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    private function syncLines(CustomerGroupDiscount $discount, array $lines): void
    {
        foreach ($lines as $line) {
            $hasAny = filled($line['company_id'] ?? null)
                || filled($line['group_id'] ?? null)
                || filled($line['potency_id'] ?? null)
                || filled($line['packing_id'] ?? null)
                || (isset($line['discount_percent']) && $line['discount_percent'] !== '' && $line['discount_percent'] !== null);

            if (! $hasAny) {
                continue;
            }

            $discount->lines()->create([
                'company_id' => $line['company_id'] ?: null,
                'group_id' => $line['group_id'] ?: null,
                'potency_id' => $line['potency_id'] ?: null,
                'packing_id' => $line['packing_id'] ?: null,
                'discount_percent' => (float) ($line['discount_percent'] ?? 0),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(CustomerGroupDiscount $item): array
    {
        $lines = old('lines', $item->exists
            ? $item->lines->map(fn ($l) => [
                'company_id' => $l->company_id,
                'group_id' => $l->group_id,
                'potency_id' => $l->potency_id,
                'packing_id' => $l->packing_id,
                'discount_percent' => $l->discount_percent,
            ])->all()
            : [[
                'company_id' => '',
                'group_id' => '',
                'potency_id' => '',
                'packing_id' => '',
                'discount_percent' => '',
            ]]);

        return array_merge([
            'item' => $item,
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'lines' => $lines,
        ], $item->exists ? $this->pagerFor($item) : [
            'position' => null,
            'total' => CustomerGroupDiscount::count(),
            'prevId' => null,
            'nextId' => null,
        ]);
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(CustomerGroupDiscount $item): array
    {
        $ids = CustomerGroupDiscount::query()->orderBy('id')->pluck('id')->all();
        $total = count($ids);
        $index = array_search($item->id, $ids, true);
        $position = $index === false ? 0 : $index + 1;

        return [
            'position' => $position,
            'total' => $total,
            'prevId' => $index !== false && $index > 0 ? $ids[$index - 1] : null,
            'nextId' => $index !== false && $index < $total - 1 ? $ids[$index + 1] : null,
        ];
    }
}
